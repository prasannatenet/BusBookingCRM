<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Driver;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_driver_and_link_a_login_account(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.drivers.store'), $this->driverData([
            'create_login' => '1', 'password' => 'Driver-Pass-1234', 'password_confirmation' => 'Driver-Pass-1234',
        ]))->assertRedirect();

        $driver = Driver::query()->where('email', 'driver@example.com')->firstOrFail();
        $this->assertNotNull($driver->user_id);
        $this->assertSame('driver', $driver->user->role->slug);
        $this->assertTrue(Hash::check('Driver-Pass-1234', $driver->user->password));
    }

    public function test_driver_login_and_dashboard_only_show_own_tours(): void
    {
        Role::query()->where('slug', 'driver')->update(['is_active' => true]);
        $driver = $this->driverWithAccount('driver@example.com');
        $other = $this->driverWithAccount('other@example.com', 'Other Driver');
        $bus = Bus::factory()->create(['status' => 'active']);
        $assigned = $this->tour($bus, $driver->user_id, 'TR-DRIVER-OWN');
        $unrelated = $this->tour($bus, $other->user_id, 'TR-DRIVER-OTHER');

        $this->post(route('driver.login.submit'), ['email' => $driver->email, 'password' => 'Driver-Pass-1234'])
            ->assertRedirect(route('driver.dashboard'));
        $this->get(route('driver.dashboard'))->assertOk()->assertSee($assigned->tour_name)->assertDontSee($unrelated->tour_name);
        $this->get(route('driver.tours.show', $unrelated))->assertNotFound();
    }

    public function test_customer_or_admin_cannot_access_driver_dashboard(): void
    {
        $this->actingAs($this->admin())->get(route('driver.dashboard'))->assertForbidden();
        $customerRole = Role::query()->where('slug', 'unassigned')->firstOrFail();
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        $this->actingAs($customer)->get(route('driver.dashboard'))->assertForbidden();
    }

    public function test_suspended_driver_cannot_log_in(): void
    {
        Role::query()->where('slug', 'driver')->update(['is_active' => true]);
        $driver = $this->driverWithAccount('driver@example.com', 'Driver', 'suspended');
        $this->post(route('driver.login.submit'), ['email' => $driver->email, 'password' => 'Driver-Pass-1234'])->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_driver_can_start_assigned_trip_and_status_is_logged(): void
    {
        $driver = $this->driverWithAccount('driver@example.com');
        $tour = $this->tour(Bus::factory()->create(['status' => 'active']), $driver->user_id, 'TR-DRIVER-STATUS');
        $tour->update(['driver_trip_status' => 'ready_for_departure']);

        $this->actingAs($driver->user)->post(route('driver.tours.status', $tour), ['action' => 'ready'])->assertSessionHasNoErrors();
        $this->assertSame('ready_for_departure', $tour->fresh()->driver_trip_status);
    }

    private function admin(): User
    {
        config(['admin.admin.name' => 'Admin', 'admin.admin.email' => 'admin@busbooking.com', 'admin.admin.password' => 'Test-Admin-Password-42!']);
        $this->seed(AdminSeeder::class);

        return User::query()->where('email', 'admin@busbooking.com')->firstOrFail();
    }

    private function driverWithAccount(string $email, string $name = 'Test Driver', string $status = 'active'): Driver
    {
        $role = Role::query()->where('slug', 'driver')->firstOrFail();
        $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => 'Driver-Pass-1234', 'role_id' => $role->id]);

        return Driver::query()->create($this->driverData(['full_name' => $name, 'email' => $email, 'license_number' => 'DL-'.strtoupper(substr(md5($email), 0, 8)), 'driver_code' => 'DR-'.strtoupper(substr(md5($email), 0, 8)), 'user_id' => $user->id, 'status' => $status]));
    }

    private function driverData(array $overrides = []): array
    {
        return array_merge(['full_name' => 'Test Driver', 'mobile_number' => '9876543210', 'email' => 'driver@example.com', 'license_number' => 'DL-123456', 'license_verification_status' => 'verified', 'experience_years' => 5, 'status' => 'active'], $overrides);
    }

    private function tour(Bus $bus, int $userId, string $code): Tour
    {
        return Tour::query()->create([
            'tour_code' => $code, 'tour_name' => $code, 'category' => 'regular_service', 'journey_type' => 'one_way', 'bus_id' => $bus->id,
            'primary_driver_id' => $userId, 'journey_date' => now()->toDateString(), 'departure_date' => now()->toDateString(), 'departure_time' => '10:00',
            'arrival_date' => now()->toDateString(), 'arrival_time' => '12:00', 'source' => 'Start', 'destination' => 'End', 'base_price' => 100, 'status' => 'published',
        ]);
    }
}
