<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bus_name',
    'registration_number',
    'operator_name',
    'bus_model',
    'manufacturer',
    'manufacturing_year',
    'bus_type',
    'categories',
    'description',
    'main_image',
    'total_seats',
    'total_berths',
    'total_decks',
    'number_of_rows',
    'number_of_columns',
    'fuel_type',
    'primary_driver_id',
    'secondary_driver_id',
    'conductor_id',
    'status',
])]
class Bus extends Model
{
    use HasAmenities;
    use HasFactory;

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'manufacturing_year' => 'integer',
            'total_seats' => 'integer',
            'total_berths' => 'integer',
            'total_decks' => 'integer',
            'number_of_rows' => 'integer',
            'number_of_columns' => 'integer',
        ];
    }

    /**
     * @return HasMany<BusImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(BusImage::class);
    }

    /**
     * @return HasMany<SeatLayout, $this>
     */
    public function seatLayouts(): HasMany
    {
        return $this->hasMany(SeatLayout::class)->orderBy('deck_number');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function primaryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_driver_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function secondaryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'secondary_driver_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conductor_id');
    }

    public function scopeAvailableForTours(Builder $query): void
    {
        $query->where('status', 'active');
    }
}
