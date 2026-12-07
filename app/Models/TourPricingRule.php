<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_id', 'boarding_stop_id', 'dropping_stop_id', 'seat_type',
    'pricing_category', 'seat_number', 'price',
])]
class TourPricingRule extends Model
{
    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function boardingStop(): BelongsTo
    {
        return $this->belongsTo(TourStop::class, 'boarding_stop_id');
    }

    public function droppingStop(): BelongsTo
    {
        return $this->belongsTo(TourStop::class, 'dropping_stop_id');
    }
}
