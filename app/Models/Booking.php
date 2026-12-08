<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['booking_reference', 'user_id', 'tour_id', 'customer_name', 'customer_email', 'customer_phone', 'alternate_phone', 'boarding_point_id', 'dropping_point_id', 'booking_status', 'payment_status', 'subtotal', 'tax_amount', 'convenience_fee', 'discount_amount', 'total_amount', 'amount_due_at_booking', 'currency', 'booking_source', 'notes', 'access_token_hash', 'confirmed_at', 'cancelled_at', 'agent_id', 'created_by_user_id', 'booking_city_id'])]
class Booking extends Model
{
    protected $table = 'booking_records';

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'tax_amount' => 'decimal:2', 'convenience_fee' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'amount_due_at_booking' => 'decimal:2', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function boardingPoint(): BelongsTo
    {
        return $this->belongsTo(TourStop::class, 'boarding_point_id');
    }

    public function droppingPoint(): BelongsTo
    {
        return $this->belongsTo(TourStop::class, 'dropping_point_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function latestPayment(): HasMany
    {
        return $this->payments()->latestOfMany();
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(BookingCancellation::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function agentCommission(): HasOne
    {
        return $this->hasOne(AgentCommission::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function bookingCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'booking_city_id');
    }

    public function amountPaid(): float
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();
        $paidAmount = (float) $payments->where('payment_status', 'paid')->sum('amount');

        if ($this->payment_status === 'refunded') {
            $cancellations = $this->relationLoaded('cancellations') ? $this->cancellations : $this->cancellations()->get();
            $paidAmount -= (float) $cancellations->where('cancellation_status', 'approved')->sum('refund_amount');
        }

        return max(0, round($paidAmount, 2));
    }

    public function amountRemaining(): float
    {
        return max(0, round((float) $this->total_amount - $this->amountPaid(), 2));
    }
}
