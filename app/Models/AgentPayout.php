<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['agent_id', 'payout_reference', 'total_amount', 'payment_method', 'payment_reference', 'payment_date', 'payout_status', 'notes', 'processed_by'])]
class AgentPayout extends Model
{
    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'payment_date' => 'date'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function commissions(): BelongsToMany
    {
        return $this->belongsToMany(AgentCommission::class, 'agent_payout_commissions')->withPivot('amount')->withTimestamps();
    }
}
