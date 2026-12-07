<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PhonePeGateway implements PaymentGatewayDriver
{
    private function baseUrl(PaymentGateway $gateway): string
    {
        return $gateway->environment === 'test' ? 'https://api-preprod.phonepe.com/apis/pg-sandbox' : 'https://api.phonepe.com/apis/pg';
    }

    private function token(PaymentGateway $gateway): string
    {
        $credentials = $gateway->credentials ?? [];

        return Http::baseUrl($this->baseUrl($gateway))->asForm()->connectTimeout(5)->timeout(20)->post('/v1/oauth/token', ['client_id' => $credentials['client_id'] ?? '', 'client_secret' => $credentials['client_secret'] ?? '', 'client_version' => $credentials['client_version'] ?? '1', 'grant_type' => 'client_credentials'])->throw()->json('access_token') ?? '';
    }

    private function client(PaymentGateway $gateway)
    {
        return Http::baseUrl($this->baseUrl($gateway))->withToken($this->token($gateway))->acceptJson()->asJson()->connectTimeout(5)->timeout(20);
    }

    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        $response = $this->client($gateway)->post('/checkout/v2/pay', ['merchantOrderId' => $payment->payment_reference, 'amount' => (int) round((float) $payment->amount * 100), 'expireAfter' => 1200, 'metaInfo' => ['udf1' => (string) $payment->id], 'paymentFlow' => ['type' => 'PG_CHECKOUT', 'message' => 'Booking '.$payment->booking->booking_reference, 'merchantUrls' => ['redirectUrl' => $context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference])]]]);
        if (! $response->successful() || empty($response->json('redirectUrl'))) {
            throw new RuntimeException('PhonePe could not create a checkout session.');
        }

        return $response->json();
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $id = (string) ($payload['merchantOrderId'] ?? '');
        if ($id === '') {
            return false;
        }
        $response = $this->client($gateway)->get('/checkout/v2/order/'.$id.'/status');

        return $response->successful() && ($response->json('state') ?? '') === 'COMPLETED';
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $secret = (string) (($gateway->credentials ?? [])['webhook_secret'] ?? '');
        $authorization = (string) $request->header('Authorization', '');

        return $secret !== '' && $authorization !== '' && hash_equals('SHA256 '.hash('sha256', $secret), $authorization);
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        try {
            $this->token($gateway);

            return ['success' => true, 'message' => 'PhonePe authentication succeeded.'];
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'PhonePe rejected these credentials.'];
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
        return $order['redirectUrl'] ?? null;
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['checkout_type' => 'redirect', 'checkout_url' => $this->checkoutUrl($gateway, $payment, $order), 'return_url' => $returnUrl, 'callback_url' => $callbackUrl];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['merchantOrderId'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        if (($payload['event'] ?? '') !== 'checkout.order.completed') {
            return null;
        }
        $data = $payload['payload'] ?? [];

        return ['order_id' => $data['merchantOrderId'] ?? null, 'payment_id' => $data['orderId'] ?? $data['merchantOrderId'] ?? null, 'amount' => $data['amount'] ?? null, 'currency' => $data['currency'] ?? 'INR'];
    }

    public function webhookFailure(array $payload): ?array
    {
        if (! in_array((string) ($payload['event'] ?? ''), ['checkout.order.failed', 'checkout.order.cancelled'], true)) {
            return null;
        }
        $data = $payload['payload'] ?? [];

        return ['order_id' => $data['merchantOrderId'] ?? null];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['orderId'] ?? $order['merchantOrderId'] ?? '');
    }
}
