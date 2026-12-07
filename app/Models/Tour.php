<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_code', 'tour_name', 'description', 'category', 'journey_type', 'bus_id', 'route_id',
    'primary_driver_id', 'secondary_driver_id', 'conductor_id', 'journey_date', 'departure_date',
    'departure_time', 'arrival_date', 'arrival_time', 'reporting_time', 'boarding_start_time',
    'boarding_closing_time', 'source', 'destination', 'distance_km', 'estimated_duration_minutes',
    'total_seats', 'total_berths', 'base_price', 'online_payment_percentage', 'main_image', 'status', 'published_at',
    'driver_instructions', 'driver_trip_status', 'actual_started_at', 'actual_completed_at',
])]
class Tour extends Model
{
    use HasAmenities;

    protected $attributes = [
        'status' => 'draft',
        'base_price' => 0,
        'online_payment_percentage' => 20,
        'total_seats' => 0,
        'total_berths' => 0,
    ];

    protected function casts(): array
    {
        return [
            'journey_date' => 'date',
            'departure_date' => 'date',
            'arrival_date' => 'date',
            'distance_km' => 'decimal:2',
            'base_price' => 'decimal:2',
            'online_payment_percentage' => 'decimal:2',
            'total_seats' => 'integer',
            'total_berths' => 'integer',
            'estimated_duration_minutes' => 'integer',
            'published_at' => 'datetime',
            'actual_started_at' => 'datetime',
            'actual_completed_at' => 'datetime',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function primaryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_driver_id');
    }

    public function secondaryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'secondary_driver_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conductor_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TourStop::class)->orderBy('stop_sequence');
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(TourPricingRule::class);
    }

    public function seatInventories(): HasMany
    {
        return $this->hasMany(TourSeatInventory::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function driverStatusLogs(): HasMany
    {
        return $this->hasMany(DriverTripStatusLog::class);
    }

    public function driverAssignmentHistories(): HasMany
    {
        return $this->hasMany(DriverAssignmentHistory::class);
    }

    /**
     * @return HasMany<TourImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class);
    }

    public function onlinePaymentAmount(float $bookingTotal): float
    {
        return round($bookingTotal * ((float) $this->online_payment_percentage / 100), 2);
    }
}
