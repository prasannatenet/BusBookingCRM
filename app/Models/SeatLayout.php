<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bus_id', 'layout_name', 'deck_number', 'layout_data'])]
class SeatLayout extends Model
{
    protected function casts(): array
    {
        return [
            'deck_number' => 'integer',
            'layout_data' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Bus, $this>
     */
    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(): array
    {
        return [
            ...($this->layout_data['seats'] ?? []),
            ...($this->layout_data['elements'] ?? []),
        ];
    }
}
