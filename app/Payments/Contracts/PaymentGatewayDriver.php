<?php

namespace App\Payments\Contracts;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

interface PaymentGatewayDriver
{
    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array;

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool;

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool;

    public function testConnection(PaymentGateway $gateway): array;

    public function publicKey(PaymentGateway $gateway): string;

    public function checkoutType(): string;

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string;

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array;

    public function paymentId(array $payload): string;

    public function webhookPayment(array $payload): ?array;

    public function webhookFailure(array $payload): ?array;

    public function orderId(array $order): string;
}
