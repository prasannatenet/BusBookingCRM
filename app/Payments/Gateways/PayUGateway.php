<?php

namespace App\Payments\Gateways;

use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Payments\Contracts\PaymentGatewayDriver;
use Illuminate\Http\Request;

class PayUGateway implements PaymentGatewayDriver
{
    public function createOrder(PaymentGateway $gateway, BookingPayment $payment, array $context = []): array
    {
        $credentials = $gateway->credentials ?? [];
        $fields = ['key' => $credentials['merchant_key'] ?? '', 'txnid' => $payment->payment_reference, 'amount' => number_format((float) $payment->amount, 2, '.', ''), 'productinfo' => 'Booking '.$payment->booking->booking_reference, 'firstname' => $payment->booking->customer_name, 'email' => $payment->booking->customer_email, 'phone' => $payment->booking->customer_phone, 'surl' => $context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference]), 'furl' => $context['return_url'] ?? route('payments.return', ['booking' => $payment->booking->booking_reference]), 'udf1' => (string) $payment->id];
        $fields['hash'] = $this->hash($fields, (string) ($credentials['merchant_salt'] ?? ''));

        return ['id' => $payment->payment_reference, 'fields' => $fields];
    }

    public function verifyCheckout(PaymentGateway $gateway, array $payload): bool
    {
        $salt = (string) (($gateway->credentials ?? [])['merchant_salt'] ?? '');
        $status = (string) ($payload['status'] ?? '');
        if ($salt === '' || $status !== 'success') {
            return false;
        }
        $fields = ['key' => $payload['key'] ?? '', 'txnid' => $payload['txnid'] ?? '', 'amount' => $payload['amount'] ?? '', 'productinfo' => $payload['productinfo'] ?? '', 'firstname' => $payload['firstname'] ?? '', 'email' => $payload['email'] ?? '', 'udf1' => $payload['udf1'] ?? ''];

        return hash_equals($this->hash($fields, $salt, $status), (string) ($payload['hash'] ?? ''));
    }

    private function hash(array $fields, string $salt, string $status = ''): string
    {
        $prefix = implode('|', [$fields['key'] ?? '', $fields['txnid'] ?? '', $fields['amount'] ?? '', $fields['productinfo'] ?? '', $fields['firstname'] ?? '', $fields['email'] ?? '', $fields['udf1'] ?? '', '', '', '', '', '', '', '', '']);

        return hash('sha512', $status === '' ? $prefix.'|'.$salt : $salt.'|'.$status.'|'.$prefix);
    }

    public function verifyWebhook(PaymentGateway $gateway, Request $request): bool
    {
        return $this->verifyCheckout($gateway, $request->all());
    }

    public function testConnection(PaymentGateway $gateway): array
    {
        $ready = ! empty(($gateway->credentials ?? [])['merchant_key']) && ! empty(($gateway->credentials ?? [])['merchant_salt']);

        return ['success' => $ready, 'message' => $ready ? 'PayU credentials are present. PayU does not provide a safe credential-only connection check.' : 'Enter the PayU merchant key and salt.'];
    }

    public function publicKey(PaymentGateway $gateway): string
    {
        return (string) (($gateway->credentials ?? [])['merchant_key'] ?? '');
    }

    public function checkoutType(): string
    {
        return 'post_redirect';
    }

    public function checkoutUrl(PaymentGateway $gateway, BookingPayment $payment, array $order): ?string
    {
        return $gateway->environment === 'test' ? 'https://test.payu.in/_payment' : 'https://secure.payu.in/_payment';
    }

    public function checkoutPayload(PaymentGateway $gateway, BookingPayment $payment, array $order, string $callbackUrl, string $returnUrl): array
    {
        return ['checkout_type' => 'post_redirect', 'checkout_url' => $this->checkoutUrl($gateway, $payment, $order), 'checkout_fields' => $order['fields'], 'return_url' => $returnUrl, 'callback_url' => $callbackUrl];
    }

    public function paymentId(array $payload): string
    {
        return (string) ($payload['mihpayid'] ?? $payload['txnid'] ?? '');
    }

    public function webhookPayment(array $payload): ?array
    {
        if (($payload['status'] ?? '') !== 'success') {
            return null;
        }

        return ['order_id' => $payload['txnid'] ?? null, 'payment_id' => $payload['mihpayid'] ?? null, 'amount' => (int) round((float) ($payload['amount'] ?? 0) * 100), 'currency' => $payload['currency'] ?? 'INR'];
    }

    public function webhookFailure(array $payload): ?array
    {
        if (! in_array(strtolower((string) ($payload['status'] ?? '')), ['failure', 'failed'], true)) {
            return null;
        }

        return ['order_id' => $payload['txnid'] ?? null];
    }

    public function orderId(array $order): string
    {
        return (string) ($order['id'] ?? '');
    }
}
