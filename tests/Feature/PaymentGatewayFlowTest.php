<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\PaymentGateway;
use App\Models\SeatLock;
use App\Models\Tour;
use App\Models\TourSeatInventory;
use App\Models\User;
use App\Payments\Gateways\RazorpayGateway;
use App\Payments\Managers\PaymentGatewayManager;
use App\Services\BookingService;
use App\Services\PaymentSettlementService;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentGatewayFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_razorpay_credentials_are_encrypted_and_not_returned_in_admin_html(): void
    {
        $this->seedAdmin();
        $gateway = $this->makeGateway();
        $stored = DB::table('payment_gateways')->where('id', $gateway->id)->value('credentials');
        $this->assertStringNotContainsString('secret-test-value', $stored);
        $this->assertSame('secret-test-value', $gateway->credentials['key_secret']);

        $this->actingAs(User::query()->where('email', 'gateway-admin@example.com')->firstOrFail())
            ->get(route('admin.payment-gateways.edit', $gateway))
            ->assertOk()
            ->assertDontSee('secret-test-value')
            ->assertSee('Saved');
    }

    public function test_provider_catalog_resolves_only_implemented_drivers(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $this->assertInstanceOf(RazorpayGateway::class, $manager->driver($this->makeGateway()));
        $this->assertTrue($manager->implemented('razorpay'));
        foreach (['stripe', 'payu', 'cashfree', 'phonepe', 'paypal'] as $provider) {
            $this->assertTrue($manager->implemented($provider));
        }
    }

    public function test_admin_can_create_gateway_with_custom_slug_without_currency_fields(): void
    {
        $this->seedAdmin();
        $admin = User::query()->where('email', 'gateway-admin@example.com')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.payment-gateways.store'), [
            'name' => 'Razorpay Main',
            'slug' => 'razorpay-main',
            'driver' => 'razorpay',
            'environment' => 'test',
            'activate' => '1',
            'credentials' => ['key_id' => 'rzp_test_public', 'key_secret' => 'secret-test-value'],
        ])->assertRedirect();

        $gateway = PaymentGateway::query()->where('slug', 'razorpay-main')->firstOrFail();
        $this->assertTrue($gateway->is_active);
        $this->assertSame(['INR'], $gateway->supported_currencies);
    }

    public function test_checkout_creates_a_server_calculated_order_and_discloses_only_the_public_key(): void
    {
        $gateway = $this->makeGateway();
        $booking = $this->makeBooking();
        Http::fake(['https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_test_1'], 200)]);

        $response = $this->postJson(route('payments.initiate', ['booking' => $booking->booking_reference, 'key' => $this->accessKey($booking)]), ['gateway_id' => $gateway->id]);

        $response->assertOk()->assertJsonPath('key', 'rzp_test_public')->assertJsonPath('amount', 43960)->assertJsonMissing(['key_secret' => 'secret-test-value']);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders' && $request['amount'] === 43960 && $request['currency'] === 'INR');
        $this->assertSame('processing', $booking->payments()->first()->fresh()->payment_status);
    }

    public function test_verified_webhook_confirms_the_booking_once_and_invalid_signatures_are_rejected(): void
    {
        $gateway = $this->makeGateway();
        $booking = $this->makeBooking();
        $payment = $booking->payments()->first();
        $payment->update(['payment_gateway_id' => $gateway->id, 'gateway' => 'razorpay', 'gateway_order_id' => 'order_test_webhook', 'payment_status' => 'processing']);
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['order_id' => 'order_test_webhook', 'id' => 'pay_test_1', 'amount' => 43960, 'currency' => 'INR']]]], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'webhook-test-secret');
        $url = route('payments.webhook', 'razorpay');

        $this->call('POST', $url, [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'invalid-signature', 'CONTENT_TYPE' => 'application/json'], $body)->assertUnauthorized();
        $this->call('POST', $url, [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => $signature, 'HTTP_X_RAZORPAY_EVENT_ID' => 'event_test_1', 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->call('POST', $url, [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => $signature, 'HTTP_X_RAZORPAY_EVENT_ID' => 'event_test_1', 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();

        $this->assertSame('confirmed', $booking->fresh()->booking_status);
        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertDatabaseCount('payment_webhook_logs', 2);
    }

    public function test_expired_seat_hold_stays_reserved_while_payment_confirmation_is_processing(): void
    {
        $booking = $this->makeBooking();
        $payment = $booking->payments()->firstOrFail();
        $payment->update(['payment_status' => 'processing']);
        $seatId = $booking->passengers()->value('tour_seat_inventory_id');
        $this->travelTo(now()->addMinutes(9));

        $releasedLocks = app(BookingService::class)->releaseExpiredLocks();
        $settled = app(PaymentSettlementService::class)->succeed($payment, 'pay_test_delayed');

        $this->assertSame(0, $releasedLocks);
        $this->assertTrue($settled);
        $this->assertSame('confirmed', $booking->fresh()->booking_status);
        $this->assertSame('booked', TourSeatInventory::query()->findOrFail($seatId)->availability_status);
        $this->assertDatabaseMissing('seat_locks', ['tour_seat_inventory_id' => $seatId]);
    }

    public function test_expired_seat_hold_is_released_when_payment_was_not_started(): void
    {
        $booking = $this->makeBooking();
        $seatId = $booking->passengers()->value('tour_seat_inventory_id');
        $this->travelTo(now()->addMinutes(9));

        $releasedLocks = app(BookingService::class)->releaseExpiredLocks();

        $this->assertSame(1, $releasedLocks);
        $this->assertSame('expired', $booking->fresh()->booking_status);
        $this->assertSame('available', TourSeatInventory::query()->findOrFail($seatId)->availability_status);
        $this->assertDatabaseMissing('seat_locks', ['tour_seat_inventory_id' => $seatId]);
    }

    private function makeGateway(): PaymentGateway
    {
        return PaymentGateway::query()->create(['name' => 'Razorpay Test', 'slug' => 'razorpay', 'driver' => 'razorpay', 'credentials' => ['key_id' => 'rzp_test_public', 'key_secret' => 'secret-test-value', 'webhook_secret' => 'webhook-test-secret'], 'configuration' => [], 'environment' => 'test', 'supported_currencies' => ['INR'], 'supported_payment_methods' => ['upi'], 'is_active' => true, 'is_default' => true, 'display_order' => 1]);
    }

    private function makeBooking(): Booking
    {
        $bus = Bus::query()->create(['bus_name' => 'Test Bus', 'registration_number' => 'TEST-'.Str::upper(Str::random(6)), 'operator_name' => 'Test Operator', 'bus_type' => 'sleeper', 'categories' => [], 'total_seats' => 1, 'total_decks' => 1, 'number_of_rows' => 1, 'number_of_columns' => 1, 'status' => 'active']);
        $tour = Tour::query()->create(['tour_code' => 'TOUR-'.Str::upper(Str::random(8)), 'tour_name' => 'Test Tour', 'category' => 'regular', 'journey_type' => 'one_way', 'bus_id' => $bus->id, 'journey_date' => today()->addDays(5), 'departure_date' => today()->addDays(5), 'departure_time' => '10:00:00', 'arrival_date' => today()->addDays(5), 'arrival_time' => '18:00:00', 'source' => 'Source', 'destination' => 'Destination', 'total_seats' => 1, 'base_price' => 2000, 'online_payment_percentage' => 20, 'status' => 'published']);
        $seat = TourSeatInventory::query()->create(['tour_id' => $tour->id, 'bus_id' => $bus->id, 'seat_number' => 'L1', 'seat_type' => 'seater', 'deck_number' => 1, 'layout_snapshot' => [], 'price' => 198.00, 'availability_status' => 'temporarily_blocked']);
        $booking = Booking::query()->create(['booking_reference' => 'BK-'.Str::upper(Str::random(10)), 'tour_id' => $tour->id, 'customer_name' => 'Test Guest', 'customer_email' => 'guest@example.com', 'customer_phone' => '9999999999', 'booking_status' => 'awaiting_payment', 'payment_status' => 'pending', 'subtotal' => 2198, 'total_amount' => 2198, 'amount_due_at_booking' => 439.60, 'currency' => 'INR', 'booking_source' => 'website', 'access_token_hash' => hash('sha256', 'session-test-key')]);
        $booking->passengers()->create(['tour_seat_inventory_id' => $seat->id, 'seat_number_snapshot' => 'L1', 'passenger_name' => 'Test Guest', 'age' => 30, 'gender' => 'other', 'seat_price' => 2198]);
        SeatLock::query()->create(['tour_id' => $tour->id, 'tour_seat_inventory_id' => $seat->id, 'session_key' => 'session-test-key', 'expires_at' => now()->addMinutes(8)]);
        $booking->payments()->create(['payment_reference' => 'PAY-'.Str::upper(Str::random(12)), 'amount' => 439.60, 'amount_due_at_booking' => 439.60, 'currency' => 'INR', 'gateway' => 'unselected', 'payment_method' => 'online_deposit', 'payment_status' => 'pending']);

        return $booking;
    }

    private function accessKey(Booking $booking): string
    {
        return Crypt::encryptString('session-test-key');
    }

    private function seedAdmin(): void
    {
        config(['admin.admin.name' => 'Gateway Admin', 'admin.admin.email' => 'gateway-admin@example.com', 'admin.admin.password' => 'Gateway-Test-Password-123!']);
        $this->seed(AdminSeeder::class);
    }
}
