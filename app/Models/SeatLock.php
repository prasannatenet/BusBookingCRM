<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tour_id', 'tour_seat_inventory_id', 'user_id', 'session_key', 'expires_at'])]
class SeatLock extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(TourSeatInventory::class, 'tour_seat_inventory_id');
    }
}
