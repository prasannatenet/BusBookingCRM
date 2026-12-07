<?php

namespace App\Jobs;

use App\Mail\DynamicEmail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\EmailLog;
use App\Services\EmailConfigurationService;
use App\Services\EmailNotificationService;
use App\Services\EmailTemplateService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Throwable;

class SendDynamicEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries;

    public array $backoff = [60, 300];

    /**
     * Create a new job instance.
     */
    public function __construct(public int $emailLogId, int $maxTries = 3)
    {
        $this->tries = max(1, min(5, $maxTries));
    }

    /**
     * Execute the job.
     */
    public function handle(EmailConfigurationService $configuration, EmailNotificationService $notifications, EmailTemplateService $templates): void
    {
        $log = EmailLog::query()->with('template', 'booking')->find($this->emailLogId);
        if (! $log || in_array($log->status, ['sent', 'skipped_smtp_not_configured', 'skipped_notification_disabled', 'skipped_template_inactive'], true)) {
            return;
        }
        $setting = $notifications->setting($log->email_type);
        if (! $setting?->is_enabled) {
            $log->update(['status' => 'skipped_notification_disabled', 'failure_reason' => 'Notification disabled by administrator.']);

            return;
        }
        if (! $log->template?->is_active) {
            $log->update(['status' => 'skipped_template_inactive', 'failure_reason' => 'Email template is inactive.']);

            return;
        }
        if (! $configuration->apply()) {
            $log->update(['status' => 'skipped_smtp_not_configured', 'failure_reason' => 'Email service is not configured or is disabled.']);

            return;
        }
        if (! $this->eligible($log)) {
            $log->update(['status' => 'skipped', 'failure_reason' => 'The related booking no longer meets notification requirements.']);

            return;
        }

        $rendered = $templates->render($log->template, $log->payload ?? []);
        $log->update(['status' => 'retrying', 'subject' => $rendered['subject'], 'failure_reason' => null]);
        try {
            Mail::mailer('smtp')->to($log->recipient_email, $log->recipient_name)->send(new DynamicEmail($rendered['subject'], $rendered['heading'], $rendered['body_html'], $rendered['footer_html']));
            $log->update(['status' => 'sent', 'sent_at' => now(), 'failure_reason' => null]);
        } catch (Throwable $exception) {
            if ($exception instanceof RfcComplianceException || preg_match('/got code "5\d{2}"/i', $exception->getMessage())) {
                $log->update(['status' => 'failed', 'failure_reason' => 'The email address or SMTP server rejected this message.']);

                return;
            }
            $log->update(['status' => 'retrying', 'failure_reason' => 'Delivery attempt failed ('.class_basename($exception).').']);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        EmailLog::query()->whereKey($this->emailLogId)->whereNotIn('status', ['sent', 'skipped', 'skipped_smtp_not_configured', 'skipped_notification_disabled', 'skipped_template_inactive'])->update([
            'status' => 'failed',
            'failure_reason' => 'Delivery failed after the configured retry attempts.'.($exception ? ' ('.class_basename($exception).')' : ''),
        ]);
    }

    private function eligible(EmailLog $log): bool
    {
        if (! $log->booking_id) {
            return true;
        }
        $booking = Booking::query()->find($log->booking_id);
        if (! $booking) {
            return false;
        }

        if ($log->email_type === 'booking_confirmed' || $log->email_type === 'tour_reminder') {
            return $booking->booking_status === 'confirmed' && ($booking->payment_status === 'paid' || $booking->booking_source === 'admin')
                && ($log->email_type !== 'tour_reminder' || ($booking->tour()->whereDate('departure_date', '>=', today())->exists()));
        }
        if ($log->email_type === 'payment_failed') {
            return $booking->booking_status !== 'confirmed' && BookingPayment::query()->whereKey($log->payload['payment_id'] ?? 0)->where('booking_id', $booking->id)->where('payment_status', 'failed')->exists();
        }
        if ($log->email_type === 'booking_cancelled') {
            return $booking->booking_status === 'cancelled';
        }

        return true;
    }
}
