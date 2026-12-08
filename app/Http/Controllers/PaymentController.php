<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use App\Models\PaymentWebhookLog;
use App\Models\SeatLock;
use App\Payments\Managers\PaymentGatewayManager;
use App\Services\EmailNotificationService;
use App\Services\PaymentSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGatewayManager $gateways, private readonly PaymentSettlementService $settlement, private readonly EmailNotificationService $emails) {}

    public function checkout(Request $request, string $booking): View
    {
        $record = $this->authorizedBooking($request, $booking);
        abort_unless($this->payableAmount($record) > 0, 409, 'This booking has no amount due.');
        abort_unless($record->booking_status !== 'confirmed' || now()->lt($this->departureAt($record)), 409, 'The remaining balance can only be paid before the tour departs.');
        $available = PaymentGateway::query()->where('is_active', true)->whereJsonContains('supported_currencies', $record->currency)
            ->when($request->filled('gateway_id'), fn ($query) => $query->whereKey($request->integer('gateway_id')))
            ->orderByDesc('is_default')->orderBy('display_order')->get()->filter(fn (PaymentGateway $gateway) => $this->gateways->implemented($gateway->driver));
        $available = $available->filter(fn (PaymentGateway $gateway) => $gateway->is_default || ! $available->contains(fn (PaymentGateway $other) => $other->is_default))->values();

        return view('bookings.payment', ['booking' => $record, 'gateways' => $available, 'accessKey' => $request->query('key')]);
    }

    public function initiate(Request $request, string $booking): JsonResponse|RedirectResponse
    {
        $record = $this->authorizedBooking($request, $booking);
        $data = $request->validate(['gateway_id' => ['required', 'integer', 'exists:payment_gateways,id']]);
        $amountDue = $this->payableAmount($record);
        abort_unless($amountDue > 0, 409);
        abort_unless($record->booking_status !== 'confirmed' || now()->lt($this->departureAt($record)), 409, 'The remaining balance can only be paid before the tour departs.');
        $gateway = PaymentGateway::query()->whereKey($data['gateway_id'])->where('is_active', true)->firstOrFail();
        abort_unless(in_array($record->currency, $gateway->supported_currencies ?? [], true), 422, 'This gateway does not support the booking currency.');
        abort_unless($this->gateways->implemented($gateway->driver), 422, 'This provider is not yet available for online payments.');
        if ($record->booking_status === 'awaiting_payment') {
            $seatIds = $record->passengers()->pluck('tour_seat_inventory_id');
            $validSeatHolds = SeatLock::query()->where('tour_id', $record->tour_id)->whereIn('tour_seat_inventory_id', $seatIds)->where('expires_at', '>', now())->count();
            abort_unless($validSeatHolds === $seatIds->count(), 409, 'The seat hold expired. Please select seats and book again.');
        }
        abort_if(BookingPayment::query()->whereBelongsTo($record)->where('payment_status', 'processing')->exists(), 409, 'A payment for this booking is already in progress.');
        $method = $record->booking_status === 'awaiting_payment' ? 'online_deposit' : 'online_balance';
        $payment = BookingPayment::query()->whereBelongsTo($record)->whereIn('payment_status', ['pending', 'failed'])->where('amount', $amountDue)->latest()->first();
        if (! $payment) {
            $payment = $record->payments()->create(['payment_reference' => 'PAY-'.Str::upper(Str::random(12)), 'amount' => $amountDue, 'amount_due_at_booking' => $amountDue, 'currency' => $record->currency, 'gateway' => $gateway->slug, 'payment_method' => $method, 'payment_status' => 'pending']);
        }
        abort_if(! $payment, 409, 'No payable transaction is available for this booking.');
        $payment->update(['payment_gateway_id' => $gateway->id, 'gateway' => $gateway->slug, 'payment_method' => $method, 'amount' => $amountDue, 'amount_due_at_booking' => $amountDue, 'currency' => $record->currency, 'payment_status' => 'processing', 'gateway_response' => null, 'failure_reason' => null]);

        $accessKey = (string) $request->query('key', '');
        $driver = $this->gateways->driver($gateway);
        $callbackUrl = route('payments.verify', ['booking' => $record->booking_reference]).'?key='.urlencode($accessKey);
        $returnUrl = route('payments.return', ['booking' => $record->booking_reference, 'key' => $accessKey]);
        try {
            $order = $driver->createOrder($gateway, $payment->load('booking'), ['return_url' => $returnUrl, 'callback_url' => $callbackUrl]);
        } catch (Throwable $exception) {
            $payment->update(['payment_status' => 'failed', 'failure_reason' => 'Could not start payment. Check gateway configuration or try another method.']);
            report($exception);
            try {
                $this->emails->paymentFailed($payment->fresh());
            } catch (Throwable) {
                report(new \RuntimeException('A payment-failure email notification could not be recorded.'));
            }

            return back()->withErrors(['payment' => 'The payment provider could not start checkout. Please try again or select another method.']);
        }
        $orderId = $this->gateways->driver($gateway)->orderId($order);
        abort_if($orderId === '', 502, 'The provider did not return an order reference.');
        $payment->update(['gateway_order_id' => $orderId, 'payment_status' => 'processing', 'gateway_response' => ['order_id' => $orderId]]);

        return response()->json($driver->checkoutPayload($gateway, $payment, $order, $callbackUrl, $returnUrl));
    }

    public function verify(Request $request, string $booking): RedirectResponse
    {
        $record = $this->authorizedBooking($request, $booking);
        $data = $request->all();
        $candidateId = (string) ($data['razorpay_order_id'] ?? $data['order_id'] ?? $data['merchantOrderId'] ?? $data['txnid'] ?? $data['session_id'] ?? '');
        $payment = BookingPayment::query()->whereBelongsTo($record)->where('payment_status', 'processing')->where(fn ($query) => $query->where('gateway_order_id', $candidateId)->orWhere('payment_reference', $candidateId))->with('paymentGateway')->firstOrFail();
        $driver = $this->gateways->driver($payment->paymentGateway);
        $data['payment_reference'] = $payment->payment_reference;
        if (! $driver->verifyCheckout($payment->paymentGateway, $data)) {
            return back()->withErrors(['payment' => 'The provider could not verify this payment. You may safely retry.']);
        }
        $result = $this->settlement->succeed($payment, $driver->paymentId($data), ['verification' => 'checkout_signature']);

        $message = $result
            ? ($record->booking_source === 'agent' ? 'Advance payment verified and sent to the admin for booking confirmation.' : 'Payment verified and booking confirmed.')
            : 'Payment succeeded after the seat hold changed. Please contact support; the payment has been recorded for review.';

        return redirect()->route('bookings.show', ['booking' => $record->booking_reference, 'key' => $request->query('key')])->with($result ? 'success' : 'payment_review', $message);
    }

    public function returnFromProvider(Request $request, string $booking): RedirectResponse
    {
        $record = $this->authorizedBooking($request, $booking);
        $candidateId = (string) ($request->input('txnid') ?? $request->query('order_id') ?? $request->query('merchantOrderId') ?? $request->query('session_id') ?? $request->query('token') ?? '');
        $payment = BookingPayment::query()->whereBelongsTo($record)->where('payment_status', 'processing')->where(fn ($query) => $query->where('gateway_order_id', $candidateId)->orWhere('payment_reference', $candidateId))->with('paymentGateway')->first();
        if (! $payment) {
            return redirect()->route('bookings.show', ['booking' => $record->booking_reference, 'key' => $request->query('key')]);
        }
        $driver = $this->gateways->driver($payment->paymentGateway);
        $payload = $request->all();
        $payload['order_id'] = $candidateId;
        $payload['payment_reference'] = $payment->payment_reference;
        try {
            if ($driver->verifyCheckout($payment->paymentGateway, $payload)) {
                $result = $this->settlement->succeed($payment, $driver->paymentId($payload), ['verification' => 'provider_return']);

                $message = $result
                    ? ($record->booking_source === 'agent' ? 'Advance payment verified and sent to the admin for booking confirmation.' : 'Payment verified and booking confirmed.')
                    : 'Payment succeeded after the seat hold changed. Please contact support.';

                return redirect()->route('bookings.show', ['booking' => $record->booking_reference, 'key' => $request->query('key')])->with($result ? 'success' : 'payment_review', $message);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route('bookings.show', ['booking' => $record->booking_reference, 'key' => $request->query('key')])->withErrors(['payment' => 'The provider has not confirmed the payment yet. If you completed payment, wait for confirmation or contact support.']);
    }

    public function webhook(Request $request, string $gateway): JsonResponse
    {
        $configuration = PaymentGateway::query()->where('slug', $gateway)->orWhere('driver', $gateway)->firstOrFail();
        abort_unless($this->gateways->implemented($configuration->driver), 404);
        $driver = $this->gateways->driver($configuration);
        $payload = $request->json()->all();
        $event = (string) data_get($payload, 'event', 'unknown');
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: $request->header('x-webhook-id') ?: data_get($payload, 'id') ?: Str::uuid());
        $log = PaymentWebhookLog::query()->firstOrCreate(['payment_gateway_id' => $configuration->id, 'external_event_id' => $eventId], ['event_type' => $event, 'payload' => $payload, 'signature_valid' => false, 'processing_status' => 'received']);
        if ($log->processed_at) {
            return response()->json(['received' => true]);
        }
        $valid = $driver->verifyWebhook($configuration, $request);
        $log->update(['signature_valid' => $valid, 'processing_status' => $valid ? 'verified' : 'rejected']);
        if (! $valid) {
            $log->update(['processing_status' => 'rejected', 'processing_error' => 'Invalid provider signature.']);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }
        try {
            $failureData = $driver->webhookFailure($payload);
            if ($failureData && is_string($failureData['order_id'] ?? null) && $failureData['order_id'] !== '') {
                $orderId = $failureData['order_id'];
                $failedPayment = BookingPayment::query()->where('payment_gateway_id', $configuration->id)->where('gateway_order_id', $orderId)->where('payment_status', 'processing')->first();
                if ($failedPayment) {
                    $failedPayment->update(['payment_status' => 'failed', 'failure_reason' => 'The payment provider could not complete this payment. Please try again or contact support.']);
                    try {
                        $this->emails->paymentFailed($failedPayment->fresh());
                    } catch (Throwable) {
                        report(new \RuntimeException('A payment-failure email notification could not be recorded.'));
                    }
                }
            }
            $settlementData = $driver->webhookPayment($payload);
            if ($settlementData) {
                $orderId = (string) ($settlementData['order_id'] ?? '');
                $paymentId = (string) ($settlementData['payment_id'] ?? '');
                $amount = (int) ($settlementData['amount'] ?? 0);
                $currency = (string) ($settlementData['currency'] ?? '');
                $payment = BookingPayment::query()->where('gateway_order_id', $orderId)->where('payment_gateway_id', $configuration->id)->firstOrFail();
                if ($amount !== (int) round((float) $payment->amount * 100) || $currency !== $payment->currency) {
                    throw new \RuntimeException('Webhook amount or currency mismatch.');
                }
                $this->settlement->succeed($payment, $paymentId, ['verification' => 'webhook', 'event_id' => $eventId]);
            }
            $log->update(['processing_status' => 'processed', 'processed_at' => now()]);
        } catch (Throwable $exception) {
            $log->update(['processing_status' => 'failed', 'processing_error' => Str::limit($exception->getMessage(), 1000)]);

            return response()->json(['message' => 'Webhook was not processed.'], 500);
        }

        return response()->json(['received' => true]);
    }

    private function authorizedBooking(Request $request, string $reference): Booking
    {
        $booking = Booking::query()->where('booking_reference', $reference)->firstOrFail();
        $authorized = $request->user()?->id === $booking->user_id;
        if (! $authorized && $request->query('key')) {
            try {
                $authorized = hash_equals($booking->access_token_hash ?? '', hash('sha256', Crypt::decryptString($request->query('key'))));
            } catch (Throwable) {
                $authorized = false;
            }
        }
        abort_unless($authorized, 403);

        return $booking;
    }

    private function payableAmount(Booking $booking): float
    {
        if ($booking->booking_status === 'awaiting_payment' && $booking->payment_status !== 'paid') {
            return (float) $booking->amount_due_at_booking;
        }

        if ($booking->booking_status === 'confirmed' && in_array($booking->payment_status, ['partial', 'pending'], true)) {
            return $booking->amountRemaining();
        }

        return 0;
    }

    private function departureAt(Booking $booking): Carbon
    {
        $tour = $booking->tour;

        return $tour->departure_date->copy()->setTimeFromTimeString((string) $tour->departure_time);
    }
}
