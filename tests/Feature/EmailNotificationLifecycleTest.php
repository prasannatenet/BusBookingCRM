<?php

namespace Tests\Feature;

use App\Jobs\SendDynamicEmailJob;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\Bus;
use App\Models\EmailLog;
use App\Models\SeatLock;
use App\Models\SmtpConfiguration;
use App\Models\Tour;
use App\Models\TourSeatInventory;
use App\Services\PaymentSettlementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailNotificationLifecycleTest extends TestCase
{
    use DatabaseMigrations;

    public function test_paid_booking_confirmation_is_queued_once_after_payment_settlement(): void
    {
        Queue::fake([SendDynamicEmailJob::class]);
        $booking = $this->bookingWithSeat('awaiting_payment', 'pending');
        $payment = $booking->payments()->create(['payment_reference' => 'PAY-TEST-CONFIRM', 'gateway' => 'razorpay', 'amount' => 500, 'amount_due_at_booking' => 500, 'currency' => 'INR', 'payment_method' => 'online_deposit', 'payment_status' => 'processing']);
        SmtpConfiguration::query()->create(['host' => 'smtp.example.com', 'port' => 587, 'encryption' => 'starttls', 'username' => 'mailer@example.com', 'password' => 'test-password', 'from_email' => 'bookings@example.com', 'from_name' => 'Bus Booking', 'is_enabled' => true]);

        $settlement = app(PaymentSettlementService::class);
        $this->assertTrue($settlement->succeed($payment, 'gateway-payment-1'));
        $this->assertTrue($settlement->succeed($payment->fresh(), 'gateway-payment-1'));

        $this->assertDatabaseHas('booking_records', ['id' => $booking->id, 'booking_status' => 'confirmed', 'payment_status' => 'paid']);
        $this->assertDatabaseHas('email_logs', ['booking_id' => $booking->id, 'email_type' => 'booking_confirmed', 'status' => 'queued']);
        Queue::assertPushed(SendDynamicEmailJob::class, 1);
        $ticketUrl = EmailLog::query()->where('booking_id', $booking->id)->firstOrFail()->payload['ticket_download_url'];
        $this->get($ticketUrl)->assertOk()->assertSeeText('Taylor Rider')->assertSeeText('Print / Save as PDF');
    }

    public function test_reminder_scheduler_logs_once_and_excludes_cancelled_bookings_when_smtp_is_missing(): void
    {
        Carbon::setTestNow('2026-12-07 08:00:00');
        $tour = $this->tourAt('2026-12-09', '08:00:00');
        $confirmed = Booking::query()->create($this->bookingData($tour, 'confirmed', 'paid'));
        Booking::query()->create($this->bookingData($tour, 'cancelled', 'refund_pending', 'BK-CANCELLED-1'));

        $this->artisan('tours:send-reminders')->assertSuccessful();
        $this->artisan('tours:send-reminders')->assertSuccessful();

        $this->assertDatabaseCount('email_logs', 1);
        $this->assertDatabaseHas('email_logs', ['booking_id' => $confirmed->id, 'email_type' => 'tour_reminder', 'status' => 'skipped_smtp_not_configured']);
        Carbon::setTestNow();
    }

    private function bookingWithSeat(string $bookingStatus, string $paymentStatus): Booking
    {
        $tour = $this->tourAt(now()->addDays(5)->toDateString(), '08:00:00');
        $seat = TourSeatInventory::query()->create(['tour_id' => $tour->id, 'bus_id' => $tour->bus_id, 'seat_number' => 'A1', 'seat_type' => 'seater', 'layout_snapshot' => [], 'availability_status' => 'temporarily_blocked']);
        $booking = Booking::query()->create($this->bookingData($tour, $bookingStatus, $paymentStatus, 'BK-CONFIRM-1'));
        BookingPassenger::query()->create(['booking_id' => $booking->id, 'tour_seat_inventory_id' => $seat->id, 'seat_number_snapshot' => 'A1', 'passenger_name' => 'Taylor Rider', 'age' => 30, 'gender' => 'other', 'seat_price' => 500]);
        SeatLock::query()->create(['tour_id' => $tour->id, 'tour_seat_inventory_id' => $seat->id, 'session_key' => 'session-hash', 'expires_at' => now()->addMinutes(10)]);

        return $booking;
    }

    private function bookingData(Tour $tour, string $bookingStatus, string $paymentStatus, string $reference = 'BK-REMINDER-1'): array
    {
        return ['booking_reference' => $reference, 'tour_id' => $tour->id, 'customer_name' => 'Taylor Rider', 'customer_email' => 'taylor@example.com', 'customer_phone' => '5551234567', 'booking_status' => $bookingStatus, 'payment_status' => $paymentStatus, 'subtotal' => 500, 'total_amount' => 500, 'amount_due_at_booking' => 500, 'currency' => 'INR', 'booking_source' => 'website', 'confirmed_at' => now()];
    }

    private function tourAt(string $departureDate, string $departureTime): Tour
    {
        $bus = Bus::factory()->create(['status' => 'active']);

        return Tour::query()->create(['tour_code' => 'TOUR-'.uniqid(), 'tour_name' => 'Coastal Express', 'category' => 'regular_service', 'journey_type' => 'one_way', 'bus_id' => $bus->id, 'journey_date' => $departureDate, 'departure_date' => $departureDate, 'departure_time' => $departureTime, 'arrival_date' => $departureDate, 'arrival_time' => '15:00:00', 'reporting_time' => '07:30:00', 'source' => 'Northport', 'destination' => 'Southport', 'total_seats' => 40, 'base_price' => 500, 'status' => 'published']);
    }
}
