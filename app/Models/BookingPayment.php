<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'payment_gateway_id', 'payment_reference', 'gateway', 'transaction_id', 'gateway_order_id', 'gateway_payment_id', 'amount', 'amount_due_at_booking', 'currency', 'payment_method', 'payment_status', 'failure_reason', 'gateway_response', 'paid_at'])]
class BookingPayment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'amount_due_at_booking' => 'decimal:2', 'gateway_response' => 'array', 'paid_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }
}
