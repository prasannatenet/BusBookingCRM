<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_id', 'route_stop_id', 'stop_name', 'address', 'latitude', 'longitude',
    'stop_sequence', 'expected_arrival_at', 'expected_departure_at', 'pickup_enabled',
    'drop_enabled', 'boarding_instructions', 'boarding_contact_number',
])]
class TourStop extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'stop_sequence' => 'integer',
            'expected_arrival_at' => 'datetime',
            'expected_departure_at' => 'datetime',
            'pickup_enabled' => 'boolean',
            'drop_enabled' => 'boolean',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function boardingPricingRules(): HasMany
    {
        return $this->hasMany(TourPricingRule::class, 'boarding_stop_id');
    }

    public function droppingPricingRules(): HasMany
    {
        return $this->hasMany(TourPricingRule::class, 'dropping_stop_id');
    }
}
