<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'requested_by', 'reason', 'cancellation_status', 'refund_amount', 'admin_notes', 'approved_at'])]
class BookingCancellation extends Model
{
    protected function casts(): array
    {
        return ['refund_amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
