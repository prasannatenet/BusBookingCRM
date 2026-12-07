<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'event_type', 'subject', 'heading', 'body_html', 'footer_text', 'available_variables', 'is_active'])]
class EmailTemplate extends Model
{
    protected function casts(): array
    {
        return ['available_variables' => 'array', 'is_active' => 'boolean'];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(EmailLog::class, 'email_template_id');
    }
}
