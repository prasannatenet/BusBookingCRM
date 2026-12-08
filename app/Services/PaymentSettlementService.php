<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\SeatLock;
use App\Models\TourSeatInventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentSettlementService
{
    /** Apply an already server-verified payment, idempotently. */
    public function succeed(BookingPayment $payment, string $gatewayPaymentId, array $response = []): bool
    {
        return DB::transaction(function () use ($payment, $gatewayPaymentId, $response): bool {
            $payment = BookingPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            if ($payment->payment_status === 'paid') {
                return true;
            }
            $isDeposit = $booking->booking_status === 'awaiting_payment';
            $isBalancePayment = $booking->booking_status === 'confirmed' && in_array($booking->payment_status, ['partial', 'pending'], true);
            if (! $isDeposit && ! $isBalancePayment) {
                return false;
            }
            $paidBefore = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
            $remainingBefore = max(0, round((float) $booking->total_amount - $paidBefore, 2));
            $expectedAmount = $isDeposit ? (float) $booking->amount_due_at_booking : $remainingBefore;
            if ((float) $payment->amount !== $expectedAmount || $payment->currency !== $booking->currency) {
                $payment->update(['payment_status' => 'review_required', 'failure_reason' => 'Gateway amount or currency did not match the booking.']);

                return false;
            }
            $passengers = collect();
            if ($isDeposit) {
                $passengers = $booking->passengers()->lockForUpdate()->get();
                foreach ($passengers as $passenger) {
                    $seat = TourSeatInventory::query()->whereKey($passenger->tour_seat_inventory_id)->lockForUpdate()->first();
                    $lock = SeatLock::query()->where('tour_seat_inventory_id', $passenger->tour_seat_inventory_id)->lockForUpdate()->first();
                    if (! $seat || $seat->availability_status !== 'temporarily_blocked' || ! $lock || ($payment->payment_status !== 'processing' && $lock->expires_at->isPast())) {
                        $payment->update(['payment_status' => 'review_required', 'gateway_payment_id' => $gatewayPaymentId, 'transaction_id' => $gatewayPaymentId, 'gateway_response' => $response, 'failure_reason' => 'Payment succeeded after seat hold expiry. Admin review or refund is required.']);

                        return false;
                    }
                }
                foreach ($passengers as $passenger) {
                    TourSeatInventory::query()->whereKey($passenger->tour_seat_inventory_id)->update(['availability_status' => 'booked']);
                    SeatLock::query()->where('tour_seat_inventory_id', $passenger->tour_seat_inventory_id)->delete();
                }
            }
            $payment->update(['payment_status' => 'paid', 'gateway_payment_id' => $gatewayPaymentId, 'transaction_id' => $gatewayPaymentId, 'gateway_response' => $response, 'failure_reason' => null, 'paid_at' => now()]);
            $paidAfter = $paidBefore + (float) $payment->amount;
            $requiresAgentConfirmation = $isDeposit && $booking->booking_source === 'agent';
            $booking->update([
                'booking_status' => $requiresAgentConfirmation ? 'awaiting_admin_confirmation' : 'confirmed',
                'payment_status' => $paidAfter >= (float) $booking->total_amount ? 'paid' : 'partial',
                ...($isDeposit && ! $requiresAgentConfirmation ? ['confirmed_at' => now()] : []),
            ]);
            if ($isDeposit && ! $requiresAgentConfirmation) {
                DB::afterCommit(function () use ($booking): void {
                    try {
                        app(EmailNotificationService::class)->bookingConfirmed(Booking::query()->findOrFail($booking->id));
                    } catch (\Throwable) {
                        Log::warning('Booking confirmation email notification could not be recorded.', ['booking_id' => $booking->id]);
                    }
                });
            }

            return true;
        });
    }
}
