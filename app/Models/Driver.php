<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'driver_code', 'full_name', 'profile_photo', 'date_of_birth', 'gender', 'mobile_number',
    'alternate_mobile', 'email', 'address', 'city', 'state', 'pincode', 'license_number', 'license_type',
    'license_issue_date', 'license_expiry_date', 'license_document_path', 'license_verification_status',
    'emergency_contact_name', 'emergency_contact_number', 'joining_date', 'experience_years', 'status', 'notes',
])]
class Driver extends Model
{
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'license_issue_date' => 'date',
            'license_expiry_date' => 'date',
            'joining_date' => 'date',
            'experience_years' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(DriverAssignmentHistory::class, 'new_driver_id');
    }
}
