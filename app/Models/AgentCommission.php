<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['agent_id', 'booking_id', 'commission_type', 'commission_rate_snapshot', 'commission_basis_amount', 'commission_amount', 'commission_status', 'earned_at', 'approved_at', 'paid_at'])]
class AgentCommission extends Model
{
    protected function casts(): array
    {
        return ['commission_rate_snapshot' => 'decimal:2', 'commission_basis_amount' => 'decimal:2', 'commission_amount' => 'decimal:2', 'earned_at' => 'datetime', 'approved_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
