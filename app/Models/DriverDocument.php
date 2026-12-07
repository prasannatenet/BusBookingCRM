<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['driver_id', 'document_type', 'document_number', 'file_path', 'issue_date', 'expiry_date', 'verification_status', 'verified_by', 'verified_at'])]
class DriverDocument extends Model
{
    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date', 'verified_at' => 'datetime'];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
