<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'driver', 'description', 'credentials', 'configuration', 'environment', 'supported_currencies', 'supported_payment_methods', 'is_active', 'is_default', 'display_order', 'last_tested_at', 'test_result'])]
class PaymentGateway extends Model
{
    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'configuration' => 'array', 'supported_currencies' => 'array', 'supported_payment_methods' => 'array', 'is_active' => 'boolean', 'is_default' => 'boolean', 'last_tested_at' => 'datetime'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }
}
