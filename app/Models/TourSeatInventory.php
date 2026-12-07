<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_id', 'bus_id', 'bus_seat_id', 'seat_number', 'seat_type', 'deck_number',
    'layout_snapshot', 'pricing_category', 'price', 'gender_restriction', 'availability_status',
])]
class TourSeatInventory extends Model
{
    protected function casts(): array
    {
        return [
            'deck_number' => 'integer',
            'layout_snapshot' => 'array',
            'price' => 'decimal:2',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }
}
