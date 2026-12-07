<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['event_type', 'is_enabled', 'settings'])]
class EmailNotificationSetting extends Model
{
    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'settings' => 'array'];
    }
}
