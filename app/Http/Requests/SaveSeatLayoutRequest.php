<?php

namespace App\Http\Requests;

use App\Models\Bus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveSeatLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    public function rules(): array
    {
        return [
            'layouts_payload' => ['required', 'string', 'max:500000'],
            'layouts' => ['required', 'array', 'min:1', 'max:2'],
            'layouts.*' => ['required', 'array:deck_number,layout_name,mode,rows,columns,items'],
            'layouts.*.deck_number' => ['required', 'integer', 'between:1,2'],
            'layouts.*.layout_name' => ['required', 'string', 'max:80'],
            'layouts.*.mode' => ['required', 'in:seater,sleeper,mixed'],
            'layouts.*.rows' => ['required', 'integer', 'between:1,20'],
            'layouts.*.columns' => ['required', 'integer', 'between:1,12'],
            'layouts.*.items' => ['present', 'array', 'max:120'],
            'layouts.*.items.*' => ['required', 'array:id,type,seat_number,deck_number,row,column,x,y,rotation,gender_restriction,pricing_category,status,price,label,side,side_position'],
            'layouts.*.items.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'layouts.*.items.*.type' => ['required', 'string', 'in:'.implode(',', array_keys(config('buses.seat_types')))],
            'layouts.*.items.*.seat_number' => ['nullable', 'string', 'max:24'],
            'layouts.*.items.*.deck_number' => ['required', 'integer', 'between:1,2'],
            'layouts.*.items.*.row' => ['required', 'integer', 'between:1,20'],
            'layouts.*.items.*.column' => ['required', 'integer', 'between:1,12'],
            'layouts.*.items.*.x' => ['required', 'numeric', 'between:0,100'],
            'layouts.*.items.*.y' => ['required', 'numeric', 'between:0,100'],
            'layouts.*.items.*.rotation' => ['required', 'integer', 'in:0,90,180,270'],
            'layouts.*.items.*.gender_restriction' => ['nullable', 'in:any,women,men'],
            'layouts.*.items.*.pricing_category' => ['nullable', 'string', 'max:40'],
            'layouts.*.items.*.status' => ['required', 'in:available,blocked'],
            'layouts.*.items.*.price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'layouts.*.items.*.label' => ['nullable', 'string', 'max:40'],
            'layouts.*.items.*.side' => ['nullable', 'in:left,right,front,rear'],
            'layouts.*.items.*.side_position' => ['nullable', 'numeric', 'between:0,100'],
            'template_name' => ['nullable', 'string', 'max:100', 'unique:seat_layout_templates,name'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $layouts = json_decode((string) $this->input('layouts_payload'), true);

        if (is_array($layouts)) {
            $this->merge(['layouts' => $layouts]);
        }
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        $seatTypes = ['regular_seat', 'sleeper_berth', 'semi_sleeper', 'ladies_seat', 'blocked_seat'];

        return [
            function (Validator $validator) use ($seatTypes): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $bus = $this->route('bus');

                if (! $bus instanceof Bus) {
                    $validator->errors()->add('layouts', 'The selected bus could not be found.');

                    return;
                }

                $layouts = $this->input('layouts', []);
                $deckNumbers = [];
                $seatNumbers = [];
                $occupiedCells = [];
                $driverCount = 0;

                foreach ($layouts as $layoutIndex => $layout) {
                    $deckNumber = (int) $layout['deck_number'];

                    if (isset($deckNumbers[$deckNumber])) {
                        $validator->errors()->add("layouts.{$layoutIndex}.deck_number", 'Each deck can only have one layout.');
                    }

                    $deckNumbers[$deckNumber] = true;

                    foreach ($layout['items'] as $itemIndex => $item) {
                        if ((int) $item['deck_number'] !== $deckNumber) {
                            $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.deck_number", 'Each item must belong to its selected deck.');
                        }

                        if ($item['row'] > $layout['rows'] || $item['column'] > $layout['columns']) {
                            $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.row", 'Item position must fit within this deck grid.');
                        }

                        $usesFloorCell = ! \in_array($item['type'], ['emergency_exit', 'driver'], true)
                            && ! ($item['type'] === 'toilet' && ($item['side'] ?? null) === 'front');
                        $cellKey = $deckNumber.':'.$item['row'].':'.$item['column'];

                        if ($item['type'] === 'driver') {
                            $driverCount++;

                            if ($deckNumber !== 1) {
                                $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.deck_number", 'The driver position must be on the lower deck.');
                            }

                            if ($driverCount > 1) {
                                $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.type", 'A bus can only have one driver position.');
                            }
                        }

                        if ($usesFloorCell && isset($occupiedCells[$cellKey])) {
                            $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.column", 'Only one layout item can occupy a grid position.');
                        }

                        if ($usesFloorCell) {
                            $occupiedCells[$cellKey] = true;
                        }
                        $isSeat = \in_array($item['type'], $seatTypes, true);
                        $seatNumber = trim((string) ($item['seat_number'] ?? ''));

                        if ($isSeat && $seatNumber === '') {
                            $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.seat_number", 'Every seat or berth requires a number.');
                        }

                        if (! $isSeat && $seatNumber !== '') {
                            $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.seat_number", 'Only seats and berths can have a seat number.');
                        }

                        if ($isSeat) {
                            $normalizedSeatNumber = mb_strtolower($seatNumber);

                            if (isset($seatNumbers[$normalizedSeatNumber])) {
                                $validator->errors()->add("layouts.{$layoutIndex}.items.{$itemIndex}.seat_number", 'Seat numbers must be unique across all decks on this bus.');
                            }

                            $seatNumbers[$normalizedSeatNumber] = true;
                        }
                    }
                }

                $expectedDecks = range(1, $bus->total_decks);
                $actualDecks = array_map('intval', array_keys($deckNumbers));
                sort($actualDecks);

                if ($actualDecks !== $expectedDecks) {
                    $validator->errors()->add('layouts', 'Provide exactly one layout for each deck configured on this bus.');
                }
            },
        ];
    }
}
