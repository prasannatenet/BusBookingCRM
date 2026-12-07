<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayGateway implements PaymentGatewayDriver
{
    private function baseUrl(PaymentGateway $gateway): string
    {
        return 'https://api.razorpay.com/v1';
    }

    private function client(PaymentGateway $gateway)
    {
        $credentials = $gateway->credentials ?? [];

        return Http::baseUrl($this->baseUrl($gateway))
            ->withBasicAuth((string) ($credentials['key_id'] ?? ''), (string) ($credentials['key_secret'] ?? ''))
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }

    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        $response = $this->client($gateway)->withHeaders(['X-Razorpay-Idempotency-Key' => (string) $payment->payment_reference])->post('/orders', [
            'amount' => (int) round((float) $payment->amount * 100),
            'currency' => $payment->currency,
            'receipt' => $payment->payment_reference,
            'notes' => ['booking_reference' => $payment->booking->booking_reference, 'payment_reference' => $payment->payment_reference],
        ]);
        if (! $response->successful() || ! is_string($response->json('id'))) {
            throw new RuntimeException('Razorpay could not create the payment order. Check the gateway configuration and try again.');
        }

        return $response->json();
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $secret = (string) (($gateway->credentials ?? [])['key_secret'] ?? '');
        $signature = (string) ($payload['razorpay_signature'] ?? '');
        $orderId = (string) ($payload['razorpay_order_id'] ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? '');
        if ($secret === '' || $signature === '' || $orderId === '' || $paymentId === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $secret = (string) (($gateway->credentials ?? [])['webhook_secret'] ?? '');
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature);
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        $response = Http::baseUrl($gateway->environment === 'test' ? 'https://api.razorpay.com/v1' : 'https://api.razorpay.com/v1')
            ->withBasicAuth((string) (($gateway->credentials ?? [])['key_id'] ?? ''), (string) (($gateway->credentials ?? [])['key_secret'] ?? ''))
            ->acceptJson()->connectTimeout(5)->timeout(15)->get('/orders', ['count' => 1]);

        return ['success' => $response->successful(), 'message' => $response->successful() ? 'Razorpay authentication succeeded.' : 'Razorpay rejected these credentials (HTTP '.$response->status().').'];
    }

    public function publicKey(PaymentGateway $gateway): string
    {
        return (string) (($gateway->credentials ?? [])['key_id'] ?? '');
    }

    public function checkoutType(): string
    {
        return 'razorpay';
    }

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string
    {
        return null;
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['key' => $this->publicKey($gateway), 'order_id' => $order['id'], 'amount' => (int) round((float) $payment->amount * 100), 'currency' => $payment->currency, 'name' => config('app.name'), 'description' => 'Booking '.$payment->booking->booking_reference, 'callback_url' => $callbackUrl, 'return_url' => $returnUrl, 'prefill' => ['name' => $payment->booking->customer_name, 'email' => $payment->booking->customer_email, 'contact' => $payment->booking->customer_phone], 'theme' => ['color' => '#146b52']];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['razorpay_payment_id'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        if (data_get($payload, 'event') !== 'payment.captured') {
            return null;
        }

        return ['order_id' => data_get($payload, 'payload.payment.entity.order_id'), 'payment_id' => data_get($payload, 'payload.payment.entity.id'), 'amount' => data_get($payload, 'payload.payment.entity.amount'), 'currency' => data_get($payload, 'payload.payment.entity.currency')];
    }

    public function webhookFailure(array $payload): ?array
    {
        if (data_get($payload, 'event') !== 'payment.failed') {
            return null;
        }

        return ['order_id' => data_get($payload, 'payload.payment.entity.order_id')];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['id'] ?? '');
    }
}
