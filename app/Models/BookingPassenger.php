<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'tour_seat_inventory_id', 'seat_number_snapshot', 'passenger_name', 'age', 'gender', 'contact_number', 'seat_price'])]
class BookingPassenger extends Model
{
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(TourSeatInventory::class, 'tour_seat_inventory_id');
    }
}
