<?php

namespace App\Services\Admin;

use App\Models\Bus;
use App\Models\SeatLayout;
use App\Models\SeatLayoutTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusSeatLayoutService
{
    /**
     * @param  list<array<string, mixed>>  $layouts
     */
    public function save(Bus $bus, array $layouts, ?string $templateName = null): void
    {
        DB::transaction(function () use ($bus, $layouts, $templateName): void {
            $seatCount = 0;
            $berthCount = 0;
            $maxRows = 1;
            $maxColumns = 1;
            $templateLayouts = [];

            foreach ($layouts as $layout) {
                $items = array_map(static function (array $item): array {
                    if ($item['type'] === 'emergency_exit') {
                        $item['side'] = $item['side'] ?? 'left';
                        $item['side_position'] = (float) ($item['side_position'] ?? $item['x'] ?? 50);
                    }

                    return $item;
                }, array_values($layout['items']));
                $data = [
                    'version' => 1,
                    'mode' => $layout['mode'],
                    'rows' => (int) $layout['rows'],
                    'columns' => (int) $layout['columns'],
                    'seats' => array_values(array_filter(
                        $items,
                        static fn (array $item): bool => \in_array(
                            $item['type'],
                            ['regular_seat', 'sleeper_berth', 'semi_sleeper', 'ladies_seat', 'blocked_seat'],
                            true,
                        ),
                    )),
                    'elements' => array_values(array_filter(
                        $items,
                        static fn (array $item): bool => ! \in_array(
                            $item['type'],
                            ['regular_seat', 'sleeper_berth', 'semi_sleeper', 'ladies_seat', 'blocked_seat'],
                            true,
                        ),
                    )),
                ];

                $bus->seatLayouts()->updateOrCreate(
                    ['deck_number' => (int) $layout['deck_number']],
                    [
                        'layout_name' => $layout['layout_name'],
                        'layout_data' => $data,
                    ],
                );

                $maxRows = max($maxRows, (int) $layout['rows']);
                $maxColumns = max($maxColumns, (int) $layout['columns']);
                $templateLayouts[] = [
                    'deck_number' => (int) $layout['deck_number'],
                    'layout_name' => $layout['layout_name'],
                    'data' => $data,
                ];

                foreach ($items as $item) {
                    if (\in_array($item['type'], ['regular_seat', 'semi_sleeper', 'ladies_seat'], true)) {
                        $seatCount++;
                    } elseif ($item['type'] === 'sleeper_berth') {
                        $berthCount++;
                    }
                }
            }

            $bus->update([
                'total_seats' => $seatCount,
                'total_berths' => $berthCount,
                'number_of_rows' => $maxRows,
                'number_of_columns' => $maxColumns,
            ]);

            if ($templateName !== null) {
                SeatLayoutTemplate::query()->create([
                    'name' => $templateName,
                    'layout_data' => [
                        'version' => 1,
                        'total_decks' => $bus->total_decks,
                        'layouts' => $templateLayouts,
                    ],
                ]);
            }
        });
    }

    public function applyTemplate(Bus $bus, SeatLayoutTemplate $template): void
    {
        $templateData = $template->layout_data;

        if (($templateData['total_decks'] ?? null) !== $bus->total_decks
            || ! isset($templateData['layouts'])
            || \count($templateData['layouts']) !== $bus->total_decks) {
            throw new \InvalidArgumentException('This template does not have the same number of decks as the selected bus.');
        }

        $layouts = array_map(static function (array $layout): array {
            return [
                'deck_number' => $layout['deck_number'],
                'layout_name' => $layout['layout_name'],
                'mode' => $layout['data']['mode'],
                'rows' => $layout['data']['rows'],
                'columns' => $layout['data']['columns'],
                'items' => [
                    ...($layout['data']['seats'] ?? []),
                    ...($layout['data']['elements'] ?? []),
                ],
            ];
        }, $templateData['layouts']);

        $this->save($bus, $layouts);
    }

    public function duplicateDeck(Bus $bus, SeatLayout $source, int $targetDeck): void
    {
        if ($source->bus_id !== $bus->id || $targetDeck < 1 || $targetDeck > $bus->total_decks) {
            throw new \InvalidArgumentException('The source layout or target deck is invalid.');
        }

        $sourceData = $source->layout_data;
        $usedSeatNumbers = [];
        $driverAlreadyPlaced = $targetDeck !== 1 || $bus->seatLayouts()
            ->where('deck_number', '!=', $targetDeck)
            ->get()
            ->contains(static fn (SeatLayout $layout): bool => collect($layout->layout_data['elements'] ?? [])
                ->contains(static fn (array $item): bool => $item['type'] === 'driver'));

        foreach ($bus->seatLayouts()->where('deck_number', '!=', $targetDeck)->get() as $layout) {
            foreach ($layout->layout_data['seats'] ?? [] as $seat) {
                $usedSeatNumbers[mb_strtolower((string) $seat['seat_number'])] = true;
            }
        }

        $duplicateItems = static function (array $items) use ($targetDeck, &$usedSeatNumbers): array {
            return array_map(static function (array $item) use ($targetDeck, &$usedSeatNumbers): array {
                $item['deck_number'] = $targetDeck;

                if (! empty($item['seat_number'])) {
                    $baseNumber = 'D'.$targetDeck.'-'.mb_substr((string) $item['seat_number'], 0, 18);
                    $seatNumber = $baseNumber;
                    $suffix = 2;

                    while (isset($usedSeatNumbers[mb_strtolower($seatNumber)])) {
                        $ending = '-'.$suffix++;
                        $seatNumber = mb_substr($baseNumber, 0, 24 - mb_strlen($ending)).$ending;
                    }

                    $item['seat_number'] = $seatNumber;
                    $usedSeatNumbers[mb_strtolower($seatNumber)] = true;
                }

                $item['id'] = Str::uuid()->toString();

                return $item;
            }, $items);
        };
        $duplicateData = [
            ...$sourceData,
            'seats' => $duplicateItems($sourceData['seats'] ?? []),
            'elements' => array_values(array_filter(
                $duplicateItems($sourceData['elements'] ?? []),
                static fn (array $item): bool => $item['type'] !== 'driver' || ! $driverAlreadyPlaced,
            )),
        ];

        DB::transaction(function () use ($bus, $source, $duplicateData, $targetDeck): void {
            $bus->seatLayouts()->updateOrCreate(
                ['deck_number' => $targetDeck],
                [
                    'layout_name' => 'Copy of '.$source->layout_name,
                    'layout_data' => $duplicateData,
                ],
            );

            $layouts = $bus->seatLayouts()->get()->map(static function (SeatLayout $layout): array {
                return [
                    'rows' => $layout->layout_data['rows'],
                    'columns' => $layout->layout_data['columns'],
                    'items' => $layout->items(),
                ];
            })->all();

            $seatCount = 0;
            $berthCount = 0;
            $maxRows = 1;
            $maxColumns = 1;

            foreach ($layouts as $layout) {
                $maxRows = max($maxRows, $layout['rows']);
                $maxColumns = max($maxColumns, $layout['columns']);

                foreach ($layout['items'] as $item) {
                    if (\in_array($item['type'], ['regular_seat', 'semi_sleeper', 'ladies_seat'], true)) {
                        $seatCount++;
                    } elseif ($item['type'] === 'sleeper_berth') {
                        $berthCount++;
                    }
                }
            }

            $bus->update([
                'total_seats' => $seatCount,
                'total_berths' => $berthCount,
                'number_of_rows' => $maxRows,
                'number_of_columns' => $maxColumns,
            ]);
        });
    }
}
