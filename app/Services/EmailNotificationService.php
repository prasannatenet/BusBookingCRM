<?php

namespace App\Services;

use App\Jobs\SendDynamicEmailJob;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CompanyProfile;
use App\Models\EmailLog;
use App\Models\EmailNotificationSetting;
use App\Models\EmailTemplate;
use App\Models\SmtpConfiguration;
use App\Models\Tour;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class EmailNotificationService
{
    private const EVENTS = ['booking_confirmed', 'payment_failed', 'seat_booking_failed', 'tour_reminder', 'booking_cancelled', 'refund_confirmed', 'test_email'];

    public function bookingConfirmed(Booking $booking): ?EmailLog
    {
        $booking->refresh();
        if ($booking->booking_status !== 'confirmed' || ($booking->payment_status !== 'paid' && $booking->booking_source !== 'admin')) {
            return null;
        }

        return $this->queueBooking($booking, 'booking_confirmed', 'booking-confirmed:'.$booking->id);
    }

    public function paymentFailed(BookingPayment $payment): ?EmailLog
    {
        $payment->loadMissing('booking.tour', 'booking.passengers');
        if ($payment->payment_status !== 'failed' || $payment->booking->booking_status === 'confirmed') {
            return null;
        }

        return $this->queueBooking($payment->booking, 'payment_failed', 'payment-failed:'.$payment->id, [
            'payment_amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'transaction_reference' => $payment->payment_reference,
            'payment_failure_reason' => 'The payment provider could not complete this payment. Please try again or contact support.',
            'payment_id' => $payment->id,
        ]);
    }

    public function seatBookingFailed(Tour $tour, string $email, string $name, array $seatNumbers, string $reason): ?EmailLog
    {
        $context = $this->baseContext() + [
            'customer_name' => $name,
            'customer_email' => $email,
            'tour_name' => $tour->tour_name,
            'tour_date' => $tour->departure_date?->format('d M Y') ?? '',
            'departure_location' => $tour->source,
            'destination' => $tour->destination,
            'seat_numbers' => implode(', ', $seatNumbers),
            'payment_failure_reason' => $reason,
        ];

        return $this->enqueue('seat_booking_failed', $email, $name, null, 'seat-failure:'.hash('sha256', strtolower($email).'|'.$tour->id.'|'.implode(',', $seatNumbers).'|'.now()->toDateString()), $context);
    }

    public function queueBooking(Booking $booking, string $eventType, string $idempotencyKey, array $extra = []): ?EmailLog
    {
        $booking->loadMissing(['tour', 'passengers', 'payments', 'boardingPoint', 'droppingPoint', 'cancellations']);
        $payment = $booking->payments->sortByDesc('id')->first();
        $passengers = $booking->passengers->map(fn ($passenger): string => $passenger->passenger_name.' (seat '.$passenger->seat_number_snapshot.')');
        $cancellation = $booking->cancellations->sortByDesc('id')->first();
        $context = $this->baseContext() + [
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->customer_email,
            'booking_reference' => $booking->booking_reference,
            'booking_date' => $booking->created_at?->format('d M Y') ?? '',
            'booking_status' => Str::headline($booking->booking_status),
            'total_amount' => $booking->currency.' '.number_format((float) $booking->total_amount, 2),
            'payment_status' => Str::headline($booking->payment_status),
            'tour_name' => $booking->tour?->tour_name ?? '',
            'tour_date' => $booking->tour?->departure_date?->format('d M Y') ?? '',
            'departure_time' => $booking->tour?->departure_time ?? '',
            'arrival_time' => $booking->tour?->arrival_time ?? '',
            'departure_location' => $booking->tour?->source ?? '',
            'destination' => $booking->tour?->destination ?? '',
            'boarding_point' => $booking->boardingPoint?->stop_name ?? '',
            'dropping_point' => $booking->droppingPoint?->stop_name ?? '',
            'passenger_details' => $passengers->implode(', '),
            'seat_numbers' => $booking->passengers->pluck('seat_number_snapshot')->implode(', '),
            'passenger_count' => (string) $booking->passengers->count(),
            'payment_amount' => $payment ? $booking->currency.' '.number_format((float) $payment->amount, 2) : '',
            'payment_method' => $payment?->payment_method ?? '',
            'transaction_reference' => $payment?->transaction_id ?: ($payment?->payment_reference ?? ''),
            'payment_failure_reason' => '',
            'ticket_download_url' => URL::temporarySignedRoute('bookings.ticket', now()->addDays(7), ['booking' => $booking->booking_reference]),
            'qr_code_url' => '',
            'days_until_tour' => (string) max(0, now()->startOfDay()->diffInDays($booking->tour?->departure_date, false)),
            'reporting_time' => $booking->tour?->reporting_time ?? '',
            'important_instructions' => $booking->tour?->description ?? '',
            'cancellation_reference' => $cancellation ? 'CAN-'.$cancellation->id : '',
            'refund_amount' => $booking->currency.' '.number_format((float) ($cancellation?->refund_amount ?? 0), 2),
        ];

        return $this->enqueue($eventType, $booking->customer_email, $booking->customer_name, $booking->id, $idempotencyKey, array_replace($context, $extra));
    }

    public function queueReminder(Booking $booking): ?EmailLog
    {
        if ($booking->booking_status !== 'confirmed' || ($booking->payment_status !== 'paid' && $booking->booking_source !== 'admin')) {
            return null;
        }

        return $this->queueBooking($booking, 'tour_reminder', 'tour-reminder:'.$booking->id.':'.$booking->tour_id.':'.$booking->tour?->departure_date?->toDateString());
    }

    public function setting(string $eventType): ?EmailNotificationSetting
    {
        return EmailNotificationSetting::query()->where('event_type', $eventType)->first();
    }

    public function events(): array
    {
        return self::EVENTS;
    }

    private function baseContext(): array
    {
        $profile = CompanyProfile::query()->first();
        $supportPhone = $this->setting('booking_confirmed')?->settings['support_phone'] ?? '';

        return ['company_name' => $profile?->company_name ?? config('app.name'), 'company_email' => $profile?->email ?? (string) (SmtpConfiguration::query()->value('from_email') ?? config('mail.from.address', '')), 'support_phone' => $profile?->mobile_number ?? $supportPhone, 'current_year' => (string) now()->year, 'test_timestamp' => now()->format('d M Y H:i T')];
    }

    private function enqueue(string $eventType, string $email, ?string $name, ?int $bookingId, string $idempotencyKey, array $context): ?EmailLog
    {
        if (! in_array($eventType, self::EVENTS, true) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $template = EmailTemplate::query()->where('event_type', $eventType)->where('is_active', true)->latest('id')->first()
            ?? EmailTemplate::query()->where('event_type', $eventType)->latest('id')->first();
        $setting = $this->setting($eventType);
        $status = ! $setting?->is_enabled ? 'skipped_notification_disabled' : (! $template?->is_active ? 'skipped_template_inactive' : (! app(EmailConfigurationService::class)->configured() ? 'skipped_smtp_not_configured' : 'queued'));
        try {
            $log = EmailLog::query()->firstOrCreate(['idempotency_key' => $idempotencyKey], [
                'recipient_email' => $email,
                'recipient_name' => $name,
                'email_template_id' => $template?->id,
                'booking_id' => $bookingId,
                'subject' => $template?->subject ?? 'Email notification',
                'email_type' => $eventType,
                'status' => $status,
                'payload' => $context,
                'failure_reason' => str_starts_with($status, 'skipped_') ? str_replace('_', ' ', $status) : null,
                'queued_at' => $status === 'queued' ? now() : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return EmailLog::query()->where('idempotency_key', $idempotencyKey)->first();
        }
        if (! $log->wasRecentlyCreated || $status !== 'queued') {
            return $log;
        }

        DB::afterCommit(function () use ($log, $setting): void {
            try {
                if (($setting?->settings['queue_enabled'] ?? true) === false) {
                    SendDynamicEmailJob::dispatchSync($log->id, (int) ($setting?->settings['retry_attempts'] ?? 3));
                } else {
                    SendDynamicEmailJob::dispatch($log->id, (int) ($setting?->settings['retry_attempts'] ?? 3))->afterCommit();
                }
            } catch (\Throwable $exception) {
                $log->update(['status' => 'failed', 'failure_reason' => 'Notification could not be queued ('.class_basename($exception).').']);
            }
        });

        return $log;
    }
}
