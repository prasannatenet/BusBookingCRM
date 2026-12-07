<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['recipient_email', 'recipient_name', 'email_template_id', 'booking_id', 'subject', 'email_type', 'status', 'idempotency_key', 'payload', 'failure_reason', 'queued_at', 'sent_at'])]
class EmailLog extends Model
{
    protected function casts(): array
    {
        return ['payload' => 'array', 'queued_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
