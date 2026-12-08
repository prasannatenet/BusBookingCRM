<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SeatLock;
use App\Models\Tour;
use App\Models\TourPricingRule;
use App\Models\TourSeatInventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly EmailNotificationService $emails) {}

    public function lockSeats(Tour $tour, array $seatIds, string $sessionKey, ?int $userId): void
    {
        DB::transaction(function () use ($tour, $seatIds, $sessionKey, $userId): void {
            $seats = TourSeatInventory::query()->where('tour_id', $tour->id)->whereIn('id', $seatIds)->lockForUpdate()->get();
            if ($seats->count() !== count(array_unique($seatIds))) {
                throw ValidationException::withMessages(['seats' => 'One or more selected seats do not belong to this tour.']);
            }
            $expiredLocks = SeatLock::query()->where('expires_at', '<=', now())->lockForUpdate()->get();
            foreach ($expiredLocks as $expiredLock) {
                if ($this->hasPaymentInProgressForSeat($expiredLock->tour_seat_inventory_id)) {
                    continue;
                }

                TourSeatInventory::query()->whereKey($expiredLock->tour_seat_inventory_id)->where('availability_status', 'temporarily_blocked')->update(['availability_status' => 'available']);
                $expiredLock->delete();
            }
            $wanted = $seats->modelKeys();
            SeatLock::query()->where('session_key', $sessionKey)->whereNotIn('tour_seat_inventory_id', $wanted)->get()->each(function (SeatLock $oldLock): void {
                TourSeatInventory::query()->whereKey($oldLock->tour_seat_inventory_id)->where('availability_status', 'temporarily_blocked')->update(['availability_status' => 'available']);
                $oldLock->delete();
            });
            foreach ($seats as $seat) {
                $lock = SeatLock::query()->where('tour_seat_inventory_id', $seat->id)->lockForUpdate()->first();
                if ($seat->availability_status !== 'available' && ! ($seat->availability_status === 'temporarily_blocked' && $lock?->session_key === $sessionKey)) {
                    throw ValidationException::withMessages(['seats' => "Seat {$seat->seat_number} is no longer available."]);
                }
                if ($lock && $lock->session_key !== $sessionKey) {
                    throw ValidationException::withMessages(['seats' => "Seat {$seat->seat_number} is being held by another customer."]);
                }
                SeatLock::query()->updateOrCreate(['tour_seat_inventory_id' => $seat->id], ['tour_id' => $tour->id, 'user_id' => $userId, 'session_key' => $sessionKey, 'expires_at' => now()->addMinutes((int) config('booking.lock_minutes', 10))]);
                $seat->update(['availability_status' => 'temporarily_blocked']);
            }
        });
    }

    public function createBooking(Tour $tour, array $data, string $sessionKey, ?int $userId = null, string $source = 'website'): Booking
    {
        return DB::transaction(function () use ($tour, $data, $sessionKey, $userId, $source): Booking {
            $ids = collect($data['passengers'])->pluck('seat_id')->map(fn ($id) => (int) $id)->unique()->values();
            if ($ids->isEmpty() || $ids->count() !== count($data['passengers'])) {
                throw ValidationException::withMessages(['passengers' => 'Each passenger must have a unique seat.']);
            }
            $seats = TourSeatInventory::query()->where('tour_id', $tour->id)->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            if ($seats->count() !== $ids->count()) {
                throw ValidationException::withMessages(['passengers' => 'A selected seat does not belong to this tour.']);
            }
            $subtotal = 0;
            $boardingPointId = $data['boarding_point_id'] ?? null;
            $droppingPointId = $data['dropping_point_id'] ?? null;
            foreach ($ids as $id) {
                $seat = $seats[$id];
                $lock = SeatLock::query()->where('tour_seat_inventory_id', $id)->lockForUpdate()->first();
                if ($seat->availability_status !== 'temporarily_blocked' || ! $lock || $lock->session_key !== $sessionKey || $lock->expires_at->isPast()) {
                    throw ValidationException::withMessages(['seats' => "Seat {$seat->seat_number} is no longer held for you. Please select again."]);
                }
                $baseFare = (float) ($seat->price ?? $tour->base_price);
                $applicableRule = $this->resolvePricingRule($tour, $seat, $boardingPointId, $droppingPointId);
                $subtotal += (float) ($applicableRule?->price ?? $tour->base_price) + $baseFare;
            }
            $subtotal = round($subtotal, 2);
            $dueAtBooking = $tour->onlinePaymentAmount($subtotal);
            $currency = strtoupper((string) ($tour->currency ?? 'INR'));
            foreach (['boarding_point_id' => 'pickup_enabled', 'dropping_point_id' => 'drop_enabled'] as $field => $flag) {
                if (! empty($data[$field]) && ! $tour->stops()->whereKey($data[$field])->where($flag, true)->exists()) {
                    throw ValidationException::withMessages([$field => 'Choose a valid stop for this tour.']);
                }
            }
            $reference = 'BK-'.Str::upper(Str::random(10));
            $booking = Booking::query()->create([
                'booking_reference' => $reference, 'user_id' => $userId, 'tour_id' => $tour->id,
                'customer_name' => $data['customer_name'], 'customer_email' => $data['customer_email'], 'customer_phone' => $data['customer_phone'],
                'alternate_phone' => $data['alternate_phone'] ?? null, 'boarding_point_id' => $data['boarding_point_id'] ?? null,
                'dropping_point_id' => $data['dropping_point_id'] ?? null, 'booking_status' => 'awaiting_payment', 'payment_status' => 'pending',
                'subtotal' => $subtotal, 'total_amount' => $subtotal, 'amount_due_at_booking' => $dueAtBooking, 'currency' => $currency, 'booking_source' => $source,
                'access_token_hash' => hash('sha256', $sessionKey),
            ]);
            foreach ($data['passengers'] as $passenger) {
                $seat = $seats[(int) $passenger['seat_id']];
                $baseFare = (float) ($seat->price ?? $tour->base_price);
                $applicableRule = $this->resolvePricingRule($tour, $seat, $boardingPointId, $droppingPointId);
                $fare = round(((float) ($applicableRule?->price ?? $tour->base_price)) + $baseFare, 2);
                $booking->passengers()->create(['tour_seat_inventory_id' => $seat->id, 'seat_number_snapshot' => $seat->seat_number, 'passenger_name' => $passenger['passenger_name'], 'age' => $passenger['age'], 'gender' => $passenger['gender'], 'contact_number' => $passenger['contact_number'] ?? null, 'seat_price' => $fare]);
            }
            $booking->payments()->create(['payment_reference' => 'PAY-'.Str::upper(Str::random(12)), 'amount' => $dueAtBooking, 'amount_due_at_booking' => $dueAtBooking, 'currency' => $currency, 'gateway' => 'unselected', 'payment_method' => 'online_deposit', 'payment_status' => 'pending']);

            return $booking->load('passengers', 'tour');
        });
    }

    /** Resolve matching tour pricing with the most specific rule taking precedence. */
    public function resolvePricingRule(Tour $tour, TourSeatInventory $seat, ?int $boardingPointId, ?int $droppingPointId): ?TourPricingRule
    {
        $rules = $tour->pricingRules()->get();
        $rule = $rules->filter(function ($rule) use ($seat, $boardingPointId, $droppingPointId): bool {
            return ($rule->boarding_stop_id === null || (int) $rule->boarding_stop_id === $boardingPointId)
                && ($rule->dropping_stop_id === null || (int) $rule->dropping_stop_id === $droppingPointId)
                && ($rule->seat_number === null || strcasecmp($rule->seat_number, $seat->seat_number) === 0)
                && ($rule->seat_type === null || $rule->seat_type === $seat->seat_type)
                && ($rule->pricing_category === null || $rule->pricing_category === $seat->pricing_category);
        })->sortByDesc(function ($rule): int {
            return (int) ($rule->boarding_stop_id !== null) + (int) ($rule->dropping_stop_id !== null)
                + (int) ($rule->seat_number !== null) * 2 + (int) ($rule->seat_type !== null) + (int) ($rule->pricing_category !== null);
        })->first();

        return $rule;
    }

    public function recordOfflinePayment(Booking $booking, string $method): void
    {
        DB::transaction(function () use ($booking, $method): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_status === 'confirmed') {
                throw ValidationException::withMessages(['booking' => 'Record a confirmed booking balance using the remaining payment action.']);
            }
            if ($booking->booking_status !== 'awaiting_payment') {
                throw ValidationException::withMessages(['booking' => 'This booking can no longer be confirmed.']);
            }
            $passengers = $booking->passengers()->lockForUpdate()->get();
            foreach ($passengers as $passenger) {
                $seat = TourSeatInventory::query()->whereKey($passenger->tour_seat_inventory_id)->lockForUpdate()->firstOrFail();
                $lock = SeatLock::query()->where('tour_seat_inventory_id', $seat->id)->lockForUpdate()->first();
                if ($seat->availability_status !== 'temporarily_blocked' || ! $lock || $lock->expires_at->isPast()) {
                    throw ValidationException::withMessages(['booking' => "Seat {$seat->seat_number} hold expired. Cancel and rebook."]);
                }
                $seat->update(['availability_status' => 'booked']);
                $lock->delete();
            }
            $depositAmount = (float) $booking->amount_due_at_booking;
            if ($depositAmount <= 0 || $depositAmount > (float) $booking->total_amount) {
                throw ValidationException::withMessages(['booking' => 'The configured booking advance is invalid.']);
            }
            $payment = $booking->payments()->where('payment_status', 'pending')->latest()->firstOrFail();
            $payment->update(['amount' => $depositAmount, 'payment_method' => $method, 'payment_status' => 'paid', 'paid_at' => now(), 'gateway' => 'offline']);
            $booking->update([
                'booking_status' => 'confirmed',
                'payment_status' => $depositAmount >= (float) $booking->total_amount ? 'paid' : 'partial',
                'confirmed_at' => now(),
            ]);
            $this->afterCommitNotification($booking->id, 'bookingConfirmed');
        });
    }

    public function confirmAgentDepositPayment(Booking $booking): float
    {
        return DB::transaction(function () use ($booking): float {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_source !== 'agent' || $booking->booking_status !== 'awaiting_admin_confirmation') {
                throw ValidationException::withMessages(['booking' => 'This booking is not awaiting agent deposit confirmation.']);
            }

            $payment = $booking->payments()->where('payment_status', 'paid')->latest()->firstOrFail();
            $depositAmount = (float) $booking->amount_due_at_booking;
            if (! $payment->payment_gateway_id || (float) $payment->amount !== $depositAmount || $depositAmount <= 0 || $depositAmount > (float) $booking->total_amount) {
                throw ValidationException::withMessages(['booking' => 'The agent deposit amount does not match the required booking advance.']);
            }

            $paidAmount = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
            $booking->update([
                'booking_status' => 'confirmed',
                'payment_status' => $paidAmount >= (float) $booking->total_amount ? 'paid' : 'partial',
                'confirmed_at' => now(),
            ]);
            $this->afterCommitNotification($booking->id, 'bookingConfirmed');

            return $depositAmount;
        });
    }

    public function recordRemainingBalancePayment(Booking $booking, string $method, ?string $transactionReference = null): float
    {
        return DB::transaction(function () use ($booking, $method, $transactionReference): float {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_status !== 'confirmed' || in_array($booking->payment_status, ['refunded', 'refund_pending'], true)) {
                throw ValidationException::withMessages(['booking' => 'Only confirmed bookings with an outstanding balance can receive a payment.']);
            }
            $tour = $booking->tour()->firstOrFail();
            $departureAt = $tour->departure_date->copy()->setTimeFromTimeString((string) $tour->departure_time);
            if (now()->greaterThanOrEqualTo($departureAt)) {
                throw ValidationException::withMessages(['booking' => 'The remaining balance must be received before the tour departs.']);
            }

            $paidAmount = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
            $remainingAmount = max(0, round((float) $booking->total_amount - $paidAmount, 2));
            if ($remainingAmount <= 0) {
                throw ValidationException::withMessages(['booking' => 'This booking has no remaining balance.']);
            }

            $booking->payments()->create([
                'payment_reference' => 'PAY-'.Str::upper(Str::random(12)),
                'transaction_id' => $transactionReference,
                'amount' => $remainingAmount,
                'amount_due_at_booking' => 0,
                'currency' => $booking->currency,
                'gateway' => 'offline',
                'payment_method' => $method,
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
            $paidAfter = $paidAmount + $remainingAmount;
            $booking->update(['payment_status' => $paidAfter >= (float) $booking->total_amount ? 'paid' : 'partial']);

            return $remainingAmount;
        });
    }

    public function releaseExpiredLocks(): int
    {
        return DB::transaction(function (): int {
            $locks = SeatLock::query()->where('expires_at', '<=', now())->lockForUpdate()->get();
            $released = 0;
            foreach ($locks as $lock) {
                if ($this->hasPaymentInProgressForSeat($lock->tour_seat_inventory_id)) {
                    continue;
                }

                $pending = Booking::query()->where('booking_status', 'awaiting_payment')->whereHas('passengers', fn ($query) => $query->where('tour_seat_inventory_id', $lock->tour_seat_inventory_id))->first();
                if ($pending) {
                    $pending->update(['booking_status' => 'expired']);
                    $pending->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
                }
                TourSeatInventory::query()->whereKey($lock->tour_seat_inventory_id)->where('availability_status', 'temporarily_blocked')->update(['availability_status' => 'available']);
                $lock->delete();
                $released++;
            }

            return $released;
        });
    }

    public function releaseSessionLocks(string $sessionKey, int $tourId): void
    {
        DB::transaction(function () use ($sessionKey, $tourId): void {
            $locks = SeatLock::query()
                ->where('session_key', $sessionKey)
                ->where('tour_id', $tourId)
                ->lockForUpdate()
                ->get();

            foreach ($locks as $lock) {
                if ($this->hasPaymentInProgressForSeat($lock->tour_seat_inventory_id)) {
                    continue;
                }

                TourSeatInventory::query()
                    ->whereKey($lock->tour_seat_inventory_id)
                    ->where('availability_status', 'temporarily_blocked')
                    ->update(['availability_status' => 'available']);

                $lock->delete();
            }
        });
    }

    public function hasPaymentInProgressForSeat(int $seatId): bool
    {
        return Booking::query()
            ->where('booking_status', 'awaiting_payment')
            ->whereHas('passengers', fn ($query) => $query->where('tour_seat_inventory_id', $seatId))
            ->whereHas('payments', fn ($query) => $query->where('payment_status', 'processing'))
            ->exists();
    }

    public function cancel(Booking $booking, string $reason, ?int $requestedBy, bool $approve = false): void
    {
        DB::transaction(function () use ($booking, $reason, $requestedBy, $approve): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_status !== 'confirmed') {
                throw ValidationException::withMessages(['booking' => 'Only confirmed bookings can be cancelled.']);
            }
            $cancellation = $booking->cancellations()->create(['requested_by' => $requestedBy, 'reason' => $reason, 'cancellation_status' => $approve ? 'approved' : 'requested', 'approved_at' => $approve ? now() : null]);
            if ($approve) {
                foreach ($booking->passengers as $passenger) {
                    TourSeatInventory::query()->whereKey($passenger->tour_seat_inventory_id)->where('availability_status', 'booked')->update(['availability_status' => 'available']);
                }
                $paidAmount = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
                $booking->update(['booking_status' => 'cancelled', 'payment_status' => $paidAmount > 0 ? 'refund_pending' : $booking->payment_status, 'cancelled_at' => now()]);
                if ($paidAmount > 0) {
                    $cancellation->update(['refund_amount' => $paidAmount]);
                }
                $this->afterCommitCancellation($booking->id, $cancellation->id);
            } else {
                $booking->update(['booking_status' => 'cancellation_requested']);
            }
        });
    }

    public function approveCancellation(Booking $booking, ?string $adminNotes = null): void
    {
        DB::transaction(function () use ($booking, $adminNotes): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_status !== 'cancellation_requested') {
                throw ValidationException::withMessages(['booking' => 'There is no pending cancellation request.']);
            }
            $cancellation = $booking->cancellations()->where('cancellation_status', 'requested')->latest()->firstOrFail();
            foreach ($booking->passengers as $passenger) {
                TourSeatInventory::query()->whereKey($passenger->tour_seat_inventory_id)->where('availability_status', 'booked')->update(['availability_status' => 'available']);
            }
            $paidAmount = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
            $cancellation->update(['cancellation_status' => 'approved', 'admin_notes' => $adminNotes, 'approved_at' => now(), 'refund_amount' => $paidAmount]);
            $booking->update(['booking_status' => 'cancelled', 'payment_status' => $paidAmount > 0 ? 'refund_pending' : $booking->payment_status, 'cancelled_at' => now()]);
            $this->afterCommitCancellation($booking->id, $cancellation->id);
        });
    }

    public function confirmRefund(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->booking_status !== 'cancelled' || $booking->payment_status !== 'refund_pending') {
                throw ValidationException::withMessages(['booking' => 'Only a cancelled booking awaiting a refund can be marked as refunded.']);
            }
            $cancellation = $booking->cancellations()->where('cancellation_status', 'approved')->latest()->firstOrFail();
            $booking->update(['payment_status' => 'refunded']);
            DB::afterCommit(function () use ($booking, $cancellation): void {
                try {
                    $this->emails->queueBooking(Booking::query()->findOrFail($booking->id), 'refund_confirmed', 'refund-confirmed:'.$booking->id.':'.$cancellation->id);
                } catch (\Throwable) {
                    Log::warning('Refund confirmation email notification could not be recorded.', ['booking_id' => $booking->id]);
                }
            });
        });
    }

    private function afterCommitNotification(int $bookingId, string $method): void
    {
        DB::afterCommit(function () use ($bookingId, $method): void {
            try {
                $this->emails->{$method}(Booking::query()->findOrFail($bookingId));
            } catch (\Throwable) {
                Log::warning('Booking email notification could not be recorded.', ['booking_id' => $bookingId, 'event' => $method]);
            }
        });
    }

    private function afterCommitCancellation(int $bookingId, int $cancellationId): void
    {
        DB::afterCommit(function () use ($bookingId, $cancellationId): void {
            try {
                $this->emails->queueBooking(Booking::query()->findOrFail($bookingId), 'booking_cancelled', 'booking-cancelled:'.$bookingId.':'.$cancellationId);
            } catch (\Throwable) {
                Log::warning('Booking cancellation email notification could not be recorded.', ['booking_id' => $bookingId]);
            }
        });
    }

    public function denyCancellation(Booking $booking, ?string $adminNotes = null): void
    {
        DB::transaction(function () use ($booking, $adminNotes): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $booking->cancellations()->where('cancellation_status', 'requested')->latest()->firstOrFail()->update(['cancellation_status' => 'denied', 'admin_notes' => $adminNotes]);
            $booking->update(['booking_status' => 'confirmed']);
        });
    }
}
