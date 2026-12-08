<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'agent_code', 'full_name', 'profile_photo', 'date_of_birth', 'gender', 'mobile_number', 'alternate_mobile', 'email', 'address', 'registered_city_id', 'state', 'pincode', 'agency_name', 'agency_type', 'business_address', 'gst_number', 'pan_number', 'business_phone', 'business_email', 'description', 'status', 'notes'])]
class Agent extends Model
{
    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registeredCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'registered_city_id');
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class)->withPivot(['assigned_by', 'assigned_at'])->withTimestamps();
    }

    public function commissionSettings(): HasMany
    {
        return $this->hasMany(AgentCommissionSetting::class);
    }

    public function activeCommissionSetting(): HasMany
    {
        return $this->commissionSettings()->where('is_active', true)->latest();
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AgentCommission::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(AgentPayout::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
