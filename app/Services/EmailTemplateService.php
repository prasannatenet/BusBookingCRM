<?php

namespace App\Services;

use App\Models\EmailTemplate;
use DOMDocument;
use DOMElement;
use DOMNode;

class EmailTemplateService
{
    public function variablesForEvent(string $eventType): array
    {
        $variables = [
            'booking_confirmed' => ['customer_name', 'company_name', 'company_email', 'support_phone', 'current_year', 'booking_reference', 'booking_date', 'booking_status', 'total_amount', 'payment_status', 'tour_name', 'tour_date', 'departure_time', 'departure_location', 'destination', 'boarding_point', 'dropping_point', 'passenger_details', 'seat_numbers', 'passenger_count', 'ticket_download_url', 'qr_code_url'],
            'payment_failed' => ['customer_name', 'company_email', 'support_phone', 'current_year', 'booking_reference', 'tour_name', 'tour_date', 'payment_amount', 'payment_method', 'transaction_reference', 'payment_failure_reason'],
            'seat_booking_failed' => ['customer_name', 'company_email', 'support_phone', 'current_year', 'tour_name', 'tour_date', 'departure_location', 'destination', 'seat_numbers', 'payment_failure_reason'],
            'tour_reminder' => ['customer_name', 'company_email', 'support_phone', 'current_year', 'booking_reference', 'tour_name', 'tour_date', 'departure_time', 'arrival_time', 'departure_location', 'destination', 'boarding_point', 'dropping_point', 'passenger_details', 'seat_numbers', 'passenger_count', 'ticket_download_url', 'qr_code_url', 'days_until_tour', 'reporting_time', 'important_instructions'],
            'booking_cancelled' => ['customer_name', 'company_email', 'support_phone', 'current_year', 'booking_reference', 'tour_name', 'cancellation_reference', 'payment_status'],
            'refund_confirmed' => ['customer_name', 'company_email', 'support_phone', 'current_year', 'booking_reference', 'refund_amount'],
            'test_email' => ['company_name', 'company_email', 'test_timestamp'],
        ];

        return isset($variables[$eventType]) ? array_values(array_unique(array_merge($variables[$eventType], $eventType === 'test_email' ? [] : ['customer_email']))) : [];
    }

    public function render(EmailTemplate $template, array $variables): array
    {
        $values = [];
        foreach ($template->available_variables ?? [] as $key) {
            $values['{{'.$key.'}}'] = htmlspecialchars((string) ($variables[$key] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return [
            'subject' => strip_tags($this->substitute($template->subject, $values)),
            'heading' => strip_tags($this->substitute($template->heading, $values)),
            'body_html' => $this->sanitize($this->substitute($template->body_html, $values)),
            'footer_html' => $this->sanitize($this->substitute((string) $template->footer_text, $values)),
        ];
    }

    public function unknownVariables(string $content, array $available): array
    {
        preg_match_all('/\{\{([^{}]+)\}\}/', $content, $matches);

        return array_values(array_unique(array_diff(array_map('trim', $matches[1]), $available)));
    }

    public function sanitize(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $document->getElementsByTagName('div')->item(0);
        if (! $root) {
            return '';
        }

        $this->sanitizeChildren($root);
        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    private function sanitizeChildren(DOMNode $node): void
    {
        $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'div', 'span', 'blockquote', 'hr'];
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            if (! in_array(strtolower($child->tagName), $allowedTags, true)) {
                $text = $node->ownerDocument->createTextNode($child->textContent);
                $node->replaceChild($text, $child);

                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $keep = ($child->tagName === 'a' && $name === 'href' && preg_match('/^(https?:|mailto:|tel:)/i', $value))
                    || ($child->tagName === 'a' && $name === 'title')
                    || ($child->tagName === 'img' && $name === 'alt')
                    || ($child->tagName === 'img' && $name === 'src' && preg_match('/^https:\/\//i', $value))
                    || ($child->tagName === 'img' && in_array($name, ['width', 'height'], true))
                    || in_array($name, ['colspan', 'rowspan'], true);
                if (! $keep) {
                    $child->removeAttributeNode($attribute);
                }
            }
            if ($child->tagName === 'a') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            $this->sanitizeChildren($child);
        }
    }

    private function substitute(string $content, array $values): string
    {
        return preg_replace('/\{\{[^{}]*\}\}/', '', strtr($content, $values)) ?? '';
    }
}
