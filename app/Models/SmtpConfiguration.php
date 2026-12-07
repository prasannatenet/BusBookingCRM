<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['host', 'port', 'encryption', 'username', 'password', 'from_email', 'from_name', 'is_enabled', 'last_tested_at', 'last_test_status'])]
class SmtpConfiguration extends Model
{
    protected function casts(): array
    {
        return ['password' => 'encrypted', 'is_enabled' => 'boolean', 'last_tested_at' => 'datetime', 'last_successful_test_at' => 'datetime'];
    }
}
