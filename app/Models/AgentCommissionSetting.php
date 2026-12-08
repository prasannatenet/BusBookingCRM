<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['agent_id', 'commission_type', 'commission_value', 'calculation_basis', 'eligibility_rule', 'is_active', 'effective_from'])]
class AgentCommissionSetting extends Model
{
    protected function casts(): array
    {
        return ['commission_value' => 'decimal:2', 'is_active' => 'boolean', 'effective_from' => 'date'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
