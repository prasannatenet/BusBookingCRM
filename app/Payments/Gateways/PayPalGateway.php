<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalGateway implements PaymentGatewayDriver
{
    private function baseUrl(PaymentGateway $gateway): string
    {
        return $gateway->environment === 'test' ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function token(PaymentGateway $gateway): string
    {
        $credentials = $gateway->credentials ?? [];

        return Http::baseUrl($this->baseUrl($gateway))->withBasicAuth((string) ($credentials['client_id'] ?? ''), (string) ($credentials['client_secret'] ?? ''))->asForm()->connectTimeout(5)->timeout(20)->post('/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token') ?? '';
    }

    private function client(PaymentGateway $gateway)
    {
        return Http::baseUrl($this->baseUrl($gateway))->withToken($this->token($gateway))->acceptJson()->asJson()->connectTimeout(5)->timeout(20);
    }

    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        $returnUrl = $context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference]);
        $response = $this->client($gateway)->post('/v2/checkout/orders', ['intent' => 'CAPTURE', 'purchase_units' => [['reference_id' => $payment->payment_reference, 'custom_id' => (string) $payment->id, 'amount' => ['currency_code' => $payment->currency, 'value' => number_format((float) $payment->amount, 2, '.', '')]]], 'application_context' => ['return_url' => $returnUrl, 'cancel_url' => $returnUrl]]);
        if (! $response->successful() || empty($response->json('id'))) {
            throw new RuntimeException('PayPal could not create an order.');
        }

        return $response->json();
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        if ($orderId === '') {
            return false;
        }
        $response = $this->client($gateway)->post('/v2/checkout/orders/'.$orderId.'/capture');

        return $response->successful() && $response->json('status') === 'COMPLETED';
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $credentials = $gateway->credentials ?? [];
        $webhookId = (string) ($credentials['webhook_id'] ?? '');
        if ($webhookId === '') {
            return false;
        }
        $headers = ['auth_algo' => $request->header('paypal-auth-algo'), 'cert_url' => $request->header('paypal-cert-url'), 'transmission_id' => $request->header('paypal-transmission-id'), 'transmission_sig' => $request->header('paypal-transmission-sig'), 'transmission_time' => $request->header('paypal-transmission-time')];

        $response = $this->client($gateway)->post('/v1/notifications/verify-webhook-signature', ['auth_algo' => $headers['auth_algo'], 'cert_url' => $headers['cert_url'], 'transmission_id' => $headers['transmission_id'], 'transmission_sig' => $headers['transmission_sig'], 'transmission_time' => $headers['transmission_time'], 'webhook_id' => $webhookId, 'webhook_event' => $request->json()->all()]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        try {
            $this->token($gateway);

            return ['success' => true, 'message' => 'PayPal authentication succeeded.'];
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'PayPal rejected these credentials.'];
        }
    }

    public function publicKey(PaymentGateway $gateway): string
    {
        return (string) (($gateway->credentials ?? [])['client_id'] ?? '');
    }

    public function checkoutType(): string
    {
        return 'redirect';
    }

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string
    {
        foreach ($order['links'] ?? [] as $link) {
            if (($link['rel'] ?? '') === 'approve') {
                return $link['href'];
            }
        }

        return null;
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['checkout_type' => 'redirect', 'checkout_url' => $this->checkoutUrl($gateway, $payment, $order), 'return_url' => $returnUrl, 'callback_url' => $callbackUrl];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['order_id'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        if (($payload['event_type'] ?? '') !== 'PAYMENT.CAPTURE.COMPLETED') {
            return null;
        }
        $resource = $payload['resource'] ?? [];

        return ['order_id' => $resource['supplementary_data']['related_ids']['order_id'] ?? null, 'payment_id' => $resource['id'] ?? null, 'amount' => (int) round((float) ($resource['amount']['value'] ?? 0) * 100), 'currency' => $resource['amount']['currency_code'] ?? null];
    }

    public function webhookFailure(array $payload): ?array
    {
        if (! in_array((string) ($payload['event_type'] ?? ''), ['PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED'], true)) {
            return null;
        }
        $resource = $payload['resource'] ?? [];

        return ['order_id' => $resource['supplementary_data']['related_ids']['order_id'] ?? null];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['id'] ?? '');
    }
}
