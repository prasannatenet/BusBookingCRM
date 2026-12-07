<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AmenityImageService
{
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'title', 'desc',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'xmlns', 'viewBox', 'width', 'height', 'fill', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'fill-rule', 'clip-rule', 'opacity', 'd', 'points', 'cx', 'cy', 'r',
        'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
    ];

    public function store(UploadedFile $file): string
    {
        if (strtolower($file->getClientOriginalExtension()) === 'svg') {
            return $this->storeSanitizedSvg($file);
        }

        $path = $file->storePublicly('amenities', 'public');

        if ($path === false) {
            throw new RuntimeException('The amenity image could not be stored on the public disk.');
        }

        return $path;
    }

    private function storeSanitizedSvg(UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false || strlen($contents) > 256000 || preg_match('/<!DOCTYPE|<!ENTITY/i', $contents) === 1) {
            throw ValidationException::withMessages([
                'image' => 'The SVG image is invalid or exceeds the safe processing limit.',
            ]);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if (! $loaded
            || ! $document->documentElement instanceof DOMElement
            || $document->documentElement->localName !== 'svg'
            || ! in_array($document->documentElement->prefix, [null, ''], true)
            || $document->documentElement->namespaceURI !== 'http://www.w3.org/2000/svg') {
            throw ValidationException::withMessages([
                'image' => 'Upload a valid SVG image with the standard SVG namespace.',
            ]);
        }

        $this->sanitizeElement($document->documentElement);
        $safeSvg = $document->saveXML($document->documentElement);

        if ($safeSvg === false) {
            throw new RuntimeException('The sanitized SVG could not be serialized.');
        }

        $path = 'amenities/'.Str::uuid().'.svg';

        if (! Storage::disk('public')->put($path, $safeSvg)) {
            throw new RuntimeException('The sanitized amenity SVG could not be stored on the public disk.');
        }

        return $path;
    }

    private function sanitizeElement(DOMElement $element): void
    {
        for ($index = $element->attributes->length - 1; $index >= 0; $index--) {
            $attribute = $element->attributes->item($index);

            if ($attribute === null || ! in_array($attribute->name, self::ALLOWED_ATTRIBUTES, true)
                || ! $this->isSafeAttribute($attribute->name, $attribute->value)) {
                if ($attribute !== null) {
                    $element->removeAttribute($attribute->name);
                }
            }
        }

        for ($index = $element->childNodes->length - 1; $index >= 0; $index--) {
            $child = $element->childNodes->item($index);

            if ($child === null) {
                continue;
            }

            if ($child instanceof DOMElement && in_array($child->localName, self::ALLOWED_ELEMENTS, true)) {
                $this->sanitizeElement($child);
            } elseif (! in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true)) {
                $element->removeChild($child);
            }
        }
    }

    private function isSafeAttribute(string $name, string $value): bool
    {
        if ($name === 'xmlns') {
            return $value === 'http://www.w3.org/2000/svg';
        }

        if (in_array($name, ['fill', 'stroke'], true)) {
            return preg_match('/^(none|currentColor|transparent|#[0-9a-f]{3,8}|[a-z]{3,20}|rgba?\\([0-9.,%\\s]+\\))$/i', $value) === 1;
        }

        if (in_array($name, ['stroke-linecap', 'stroke-linejoin'], true)) {
            return in_array($value, ['butt', 'round', 'square', 'miter', 'bevel'], true);
        }

        if (in_array($name, ['fill-rule', 'clip-rule'], true)) {
            return in_array($value, ['nonzero', 'evenodd'], true);
        }

        $pattern = $name === 'd'
            ? '/^[MmZzLlHhVvCcSsQqTtAa0-9.,+\\-\\s]+$/'
            : '/^[0-9.,+\\-\\s%]+$/';

        return preg_match($pattern, $value) === 1;
    }
}
