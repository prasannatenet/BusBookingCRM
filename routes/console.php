<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:release-expired-locks')->everyMinute()->withoutOverlapping();
Schedule::command('tours:send-reminders')->everyFifteenMinutes()->withoutOverlapping(30)->onOneServer();
Artisan::command('bookings:release-expired-locks', function (BookingService $service): int {
    $released = $service->releaseExpiredLocks();
    $this->info("Released {$released} expired seat locks.");

    return self::SUCCESS;
})->purpose('Release expired booking seat locks');
