<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\City;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_multiple_agents_to_multiple_cities(): void
    {
        $admin = $this->admin();
        $jaipur = City::query()->create(['name' => 'Jaipur', 'state' => 'Rajasthan']);
        $ajmer = City::query()->create(['name' => 'Ajmer', 'state' => 'Rajasthan']);

        foreach (['one@example.com', 'two@example.com'] as $email) {
            $this->actingAs($admin)->post(route('admin.agents.store'), $this->agentData([
                'email' => $email,
                'city_ids' => [$jaipur->id, $ajmer->id],
            ]))->assertRedirect();
        }

        $this->assertDatabaseCount('agents', 2);
        $this->assertDatabaseCount('agent_city', 4);
        $this->assertDatabaseHas('agent_city', ['city_id' => $jaipur->id]);
    }

    public function test_agent_can_log_in_and_inactive_agent_cannot(): void
    {
        Role::query()->where('slug', 'agent')->update(['is_active' => true]);
        $activeAgent = $this->agentWithAccount('active@example.com');

        $this->post(route('agent.login.submit'), ['email' => 'active@example.com', 'password' => 'Agent-Pass-1234'])
            ->assertRedirect(route('agent.dashboard'));
        $this->get(route('agent.dashboard'))->assertOk()->assertSee('admin-shell')->assertSee('statistics-grid')->assertSee($activeAgent->full_name);

        auth()->logout();
        $this->agentWithAccount('inactive@example.com', 'inactive');
        $this->post(route('agent.login.submit'), ['email' => 'inactive@example.com', 'password' => 'Agent-Pass-1234'])
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_agent_cannot_open_admin_routes(): void
    {
        $agent = $this->agentWithAccount('agent@example.com');

        $this->actingAs($agent->user)->get(route('admin.agents.index'))->assertForbidden();
        $this->actingAs($agent->user)->get(route('agent.bookings.index'))->assertOk();
    }

    private function admin(): User
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();
        $role->update(['is_active' => true]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function agentWithAccount(string $email, string $status = 'active'): Agent
    {
        $role = Role::query()->where('slug', 'agent')->firstOrFail();
        $user = User::query()->create(['name' => 'Test Agent', 'email' => $email, 'password' => 'Agent-Pass-1234', 'role_id' => $role->id]);

        return Agent::query()->create(['user_id' => $user->id, 'agent_code' => 'AG-'.strtoupper(substr(md5($email), 0, 8)), 'full_name' => 'Test Agent', 'email' => $email, 'mobile_number' => '9876543210', 'agency_type' => 'individual', 'status' => $status]);
    }

    private function agentData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Test Agent', 'email' => 'one@example.com', 'mobile_number' => '9876543210', 'agency_type' => 'individual', 'status' => 'active',
            'commission_type' => 'percentage', 'commission_value' => 5, 'calculation_basis' => 'base_ticket_amount', 'eligibility_rule' => 'confirmed_and_paid',
        ], $overrides);
    }
}
