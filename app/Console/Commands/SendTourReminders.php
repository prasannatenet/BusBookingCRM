<?php

namespace App\Console\Commands;

use App\Models\EmailNotificationSetting;
use App\Models\Tour;
use App\Services\EmailNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tours:send-reminders')]
#[Description('Queue reminder emails for confirmed bookings approaching tour departure.')]
class SendTourReminders extends Command
{
    public function handle(EmailNotificationService $notifications): int
    {
        $setting = EmailNotificationSetting::query()->where('event_type', 'tour_reminder')->first();
        if (! $setting?->is_enabled) {
            $this->info('Tour reminders are disabled.');

            return self::SUCCESS;
        }

        $settings = $setting->settings ?? [];
        $timezone = $settings['timezone'] ?? config('app.timezone');
        $hoursBefore = max(1, min(720, (int) ($settings['hours_before'] ?? 48)));
        $windowStart = CarbonImmutable::now($timezone)->addHours($hoursBefore);
        $windowEnd = $windowStart->addMinutes(15);
        $queued = 0;

        Tour::query()->whereDate('departure_date', '>=', $windowStart->toDateString())->whereDate('departure_date', '<=', $windowEnd->toDateString())->with(['bookings' => function ($query): void {
            $query->where('booking_status', 'confirmed')->where(function ($query): void {
                $query->where('payment_status', 'paid')->orWhere('booking_source', 'admin');
            })->with(['tour', 'passengers', 'payments', 'boardingPoint', 'droppingPoint', 'cancellations']);
        }])->chunkById(100, function ($tours) use ($windowStart, $windowEnd, $timezone, $notifications, &$queued): void {
            foreach ($tours as $tour) {
                $departureAt = CarbonImmutable::parse($tour->departure_date->toDateString().' '.$tour->departure_time, $timezone);
                if ($departureAt->lt($windowStart) || $departureAt->gte($windowEnd) || $tour->status === 'cancelled') {
                    continue;
                }
                foreach ($tour->bookings as $booking) {
                    $log = $notifications->queueReminder($booking);
                    if ($log?->wasRecentlyCreated && $log->status === 'queued') {
                        $queued++;
                    }
                }
            }
        });

        $this->info("Queued {$queued} tour reminder(s).");

        return self::SUCCESS;
    }
}
