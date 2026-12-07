<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StripeGateway implements PaymentGatewayDriver
{
    private function client(PaymentGateway $gateway)
    {
        return Http::baseUrl('https://api.stripe.com/v1')->withToken((string) (($gateway->credentials ?? [])['secret_key'] ?? ''))->asForm()->acceptJson()->connectTimeout(5)->timeout(20);
    }

    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        return $this->client($gateway)->post('/checkout/sessions', ['mode' => 'payment', 'success_url' => ($context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference])).'&session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => $context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference]), 'client_reference_id' => $payment->payment_reference, 'metadata[payment_reference]' => $payment->payment_reference, 'line_items[0][price_data][currency]' => strtolower($payment->currency), 'line_items[0][price_data][unit_amount]' => (int) round((float) $payment->amount * 100), 'line_items[0][price_data][product_data][name]' => 'Booking '.$payment->booking->booking_reference, 'line_items[0][quantity]' => 1])->throw()->json();
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $id = (string) ($payload['session_id'] ?? '');
        if ($id === '') {
            return false;
        }
        $session = $this->client($gateway)->asJson()->get('/checkout/sessions/'.$id)->throw()->json();

        return ($session['payment_status'] ?? '') === 'paid' && ($session['client_reference_id'] ?? '') === ($payload['payment_reference'] ?? '');
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $secret = (string) (($gateway->credentials ?? [])['webhook_secret'] ?? '');
        $header = (string) $request->header('Stripe-Signature', '');
        if ($secret === '' || $header === '') {
            return false;
        }
        $parts = collect(explode(',', $header))->mapWithKeys(function (string $part): array {
            $pair = explode('=', $part, 2);

            return count($pair) === 2 ? [$pair[0] => $pair[1]] : [];
        });
        $timestamp = (string) $parts->get('t', '');
        $signature = (string) $parts->get('v1', '');

        return $timestamp !== '' && $signature !== '' && abs(time() - (int) $timestamp) <= 300 && hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature);
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        $response = $this->client($gateway)->asJson()->get('/account');

        return ['success' => $response->successful(), 'message' => $response->successful() ? 'Stripe authentication succeeded.' : 'Stripe rejected these credentials (HTTP '.$response->status().').'];
    }

    public function publicKey(PaymentGateway $gateway): string
    {
        return (string) (($gateway->credentials ?? [])['publishable_key'] ?? '');
    }

    public function checkoutType(): string
    {
        return 'redirect';
    }

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string
    {
        return $order['url'] ?? null;
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['checkout_type' => 'redirect', 'checkout_url' => $this->checkoutUrl($gateway, $payment, $order), 'return_url' => $returnUrl, 'callback_url' => $callbackUrl];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['payment_intent'] ?? $payload['session_id'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        if (($payload['type'] ?? '') !== 'checkout.session.completed') {
            return null;
        }
        $session = $payload['data']['object'] ?? [];

        return ['order_id' => $session['id'] ?? null, 'payment_id' => $session['payment_intent'] ?? $session['id'] ?? null, 'amount' => $session['amount_total'] ?? null, 'currency' => strtoupper($session['currency'] ?? ''), 'payment_reference' => $session['client_reference_id'] ?? null];
    }

    public function webhookFailure(array $payload): ?array
    {
        if (($payload['type'] ?? '') !== 'checkout.session.async_payment_failed') {
            return null;
        }

        return ['order_id' => data_get($payload, 'data.object.id')];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['id'] ?? '');
    }
}
