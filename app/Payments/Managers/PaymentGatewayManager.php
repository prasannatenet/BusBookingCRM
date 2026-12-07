<?php

namespace App\Payments\Managers;

use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use App\Payments\Gateways\CashfreeGateway;
use App\Payments\Gateways\PayPalGateway;
use App\Payments\Gateways\PayUGateway;
use App\Payments\Gateways\PhonePeGateway;
use App\Payments\Gateways\RazorpayGateway;
use App\Payments\Gateways\StripeGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /** Only trusted, implemented drivers may be resolved from persisted configuration. */
    private const DRIVERS = [
        'razorpay' => RazorpayGateway::class,
        'stripe' => StripeGateway::class,
        'payu' => PayUGateway::class,
        'cashfree' => CashfreeGateway::class,
        'phonepe' => PhonePeGateway::class,
        'paypal' => PayPalGateway::class,
    ];

    private const CATALOG = [
        'razorpay' => ['name' => 'Razorpay', 'driver' => 'razorpay', 'implemented' => true, 'fields' => ['key_id', 'key_secret', 'webhook_secret'], 'required_fields' => ['key_id', 'key_secret']],
        'stripe' => ['name' => 'Stripe', 'driver' => 'stripe', 'implemented' => true, 'fields' => ['publishable_key', 'secret_key', 'webhook_secret'], 'required_fields' => ['publishable_key', 'secret_key']],
        'payu' => ['name' => 'PayU', 'driver' => 'payu', 'implemented' => true, 'fields' => ['merchant_key', 'merchant_salt', 'webhook_secret'], 'required_fields' => ['merchant_key', 'merchant_salt']],
        'cashfree' => ['name' => 'Cashfree', 'driver' => 'cashfree', 'implemented' => true, 'fields' => ['app_id', 'secret_key', 'api_version', 'webhook_secret'], 'required_fields' => ['app_id', 'secret_key']],
        'phonepe' => ['name' => 'PhonePe', 'driver' => 'phonepe', 'implemented' => true, 'fields' => ['client_id', 'client_secret', 'client_version', 'merchant_id', 'webhook_secret'], 'required_fields' => ['client_id', 'client_secret', 'client_version', 'merchant_id']],
        'paypal' => ['name' => 'PayPal', 'driver' => 'paypal', 'implemented' => true, 'fields' => ['client_id', 'client_secret', 'webhook_id'], 'required_fields' => ['client_id', 'client_secret']],
    ];

    public function catalog(): array
    {
        return self::CATALOG;
    }

    public function driver(PaymentGateway $gateway): PaymentGatewayDriver
    {
        $class = self::DRIVERS[$gateway->driver] ?? null;
        if ($class === null) {
            throw new InvalidArgumentException('This payment provider is registered in the catalog but its secure payment driver is not yet implemented.');
        }

        return app($class);
    }

    public function implemented(string $driver): bool
    {
        return isset(self::DRIVERS[$driver]);
    }
}
