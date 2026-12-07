<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_PASSWORD = 'Test-Admin-Password-42!';

    public function test_admin_can_log_in_and_view_the_dashboard(): void
    {
        $admin = $this->seedAdmin();
        $this->assertNotSame(self::TEST_PASSWORD, $admin->password);
        $this->assertTrue(Hash::check(self::TEST_PASSWORD, $admin->password));
        $this->assertTrue($admin->can('future-module.manage'));

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@busbooking.com',
            'password' => self::TEST_PASSWORD,
            'remember' => '1',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('System overview')
            ->assertSee('No bookings yet')
            ->assertSee('Driver Management')
            ->assertSee('/assets/admin/css/admin.css');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertFileExists(public_path('assets/admin/css/admin.css'));
        $this->assertFileExists(public_path('assets/admin/js/admin.js'));
    }

    public function test_invalid_credentials_return_a_login_error(): void
    {
        $this->seedAdmin();

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@busbooking.com',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_homepage_displays_public_tours_and_credentials_are_hidden_in_production(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Explore upcoming tours');

        config(['app.env' => 'local']);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSeeText('admin@busbooking.com')
            ->assertSeeText('Admin@12345');

        config(['app.env' => 'production']);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSeeText('admin@busbooking.com')
            ->assertDontSeeText('Admin@12345');
    }

    public function test_inactive_roles_cannot_access_the_admin_dashboard(): void
    {
        $agentRole = Role::query()->where('slug', 'agent')->firstOrFail();
        $agent = User::factory()->create(['role_id' => $agentRole->id]);

        $this->actingAs($agent)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_access_to_the_dashboard(): void
    {
        $admin = $this->seedAdmin();

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_login_attempts_are_throttled(): void
    {
        $this->seedAdmin();
        $key = Str::transliterate('admin@busbooking.com|127.0.0.1');
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'admin@busbooking.com',
                'password' => 'incorrect-password',
            ]);
        }

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@busbooking.com',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_admin_seeder_does_not_replace_an_existing_password(): void
    {
        config([
            'admin.admin.name' => 'Admin',
            'admin.admin.email' => 'admin@busbooking.com',
            'admin.admin.password' => self::TEST_PASSWORD,
        ]);
        $role = Role::query()->where('slug', 'admin')->firstOrFail();
        $existing = User::factory()->create([
            'email' => 'admin@busbooking.com',
            'password' => Hash::make('Keep-This-Password-42'),
            'role_id' => $role->id,
        ]);

        $this->seed(AdminSeeder::class);

        $this->assertTrue(Hash::check('Keep-This-Password-42', $existing->fresh()->password));
    }

    public function test_dashboard_uses_available_counts_and_only_successful_payment_revenue(): void
    {
        $admin = $this->seedAdmin();

        Bus::factory()->count(2)->create();

        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name');
            $table->string('journey');
            $table->date('travel_date');
            $table->decimal('amount', 10, 2);
            $table->string('status');
            $table->timestamps();
        });
        DB::table('bookings')->insert([
            [
                'customer_name' => 'Rider One',
                'journey' => 'North to South',
                'travel_date' => now()->toDateString(),
                'amount' => 100,
                'status' => 'confirmed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->decimal('amount', 10, 2);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
        DB::table('payments')->insert([
            [
                'status' => 'successful',
                'amount' => 150,
                'paid_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'status' => 'pending',
                'amount' => 900,
                'paid_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rider One')
            ->assertSee('North to South')
            ->assertSee('150.00')
            ->assertSee('Live database data');
    }

    private function seedAdmin(): User
    {
        config([
            'admin.admin.name' => 'Admin',
            'admin.admin.email' => 'admin@busbooking.com',
            'admin.admin.password' => self::TEST_PASSWORD,
        ]);

        $this->seed(AdminSeeder::class);

        return User::query()->where('email', 'admin@busbooking.com')->firstOrFail();
    }
}
