<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CashfreeGateway implements PaymentGatewayDriver
{
    private function client(PaymentGateway $gateway)
    {
        return Http::baseUrl($gateway->environment === 'test' ? 'https://sandbox.cashfree.com/pg' : 'https://api.cashfree.com/pg')->withHeaders(['x-client-id' => (string) (($gateway->credentials ?? [])['app_id'] ?? ''), 'x-client-secret' => (string) (($gateway->credentials ?? [])['secret_key'] ?? ''), 'x-api-version' => (string) (($gateway->credentials ?? [])['api_version'] ?? '2023-08-01')])->acceptJson()->asJson()->connectTimeout(5)->timeout(20);
    }

    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        $response = $this->client($gateway)->withHeaders(['x-idempotency-key' => hash('sha256', $payment->payment_reference)])->post('/orders', ['order_id' => $payment->payment_reference, 'order_amount' => (float) $payment->amount, 'order_currency' => $payment->currency, 'customer_details' => ['customer_id' => $payment->booking->booking_reference, 'customer_name' => $payment->booking->customer_name, 'customer_email' => $payment->booking->customer_email, 'customer_phone' => $payment->booking->customer_phone], 'order_meta' => ['return_url' => ($context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference])).'&order_id={order_id}']]);
        if (! $response->successful() || empty($response->json('payment_session_id'))) {
            throw new RuntimeException('Cashfree could not create a payment session.');
        }

        return $response->json();
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        if ($orderId === '') {
            return false;
        }
        $response = $this->client($gateway)->get('/orders/'.$orderId)->throw()->json();

        return ($response['order_status'] ?? '') === 'PAID' && ($response['order_currency'] ?? '') === ($payload['currency'] ?? $response['order_currency'] ?? '');
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $secret = (string) (($gateway->credentials ?? [])['webhook_secret'] ?? '');
        $signature = (string) $request->header('x-webhook-signature', '');
        $timestamp = (string) $request->header('x-webhook-timestamp', '');

        return $secret !== '' && $signature !== '' && $timestamp !== '' && hash_equals(base64_encode(hash_hmac('sha256', $timestamp.$request->getContent(), $secret, true)), $signature);
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        $response = $this->client($gateway)->get('/orders', ['limit' => 1]);

        return ['success' => $response->successful() || $response->status() === 400, 'message' => $response->successful() || $response->status() === 400 ? 'Cashfree authentication succeeded.' : 'Cashfree rejected these credentials (HTTP '.$response->status().').'];
    }

    public function publicKey(PaymentGateway $gateway): string
    {
        return (string) (($gateway->credentials ?? [])['app_id'] ?? '');
    }

    public function checkoutType(): string
    {
        return 'cashfree';
    }

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string
    {
        return null;
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['checkout_type' => 'cashfree', 'payment_session_id' => $order['payment_session_id'] ?? '', 'cashfree_mode' => $gateway->environment === 'test' ? 'sandbox' : 'production', 'return_url' => $returnUrl, 'callback_url' => $callbackUrl];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['cf_payment_id'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        $data = $payload['data'] ?? [];
        if (($data['payment']['payment_status'] ?? '') !== 'SUCCESS') {
            return null;
        }

        return ['order_id' => $data['order']['order_id'] ?? null, 'payment_id' => (string) ($data['payment']['cf_payment_id'] ?? ''), 'amount' => (int) round((float) ($data['payment']['payment_amount'] ?? 0) * 100), 'currency' => $data['order']['order_currency'] ?? null];
    }

    public function webhookFailure(array $payload): ?array
    {
        $data = $payload['data'] ?? [];
        if (! in_array(strtoupper((string) ($data['payment']['payment_status'] ?? '')), ['FAILED', 'USER_DROPPED', 'CANCELLED'], true)) {
            return null;
        }

        return ['order_id' => $data['order']['order_id'] ?? null];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['order_id'] ?? '');
    }
}
