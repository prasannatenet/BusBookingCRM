<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\City;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(Request $request): View
    {
        $agents = Agent::query()->with(['cities', 'user', 'activeCommissionSetting'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(fn ($builder) => $builder->where('full_name', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('cities', fn ($cities) => $cities->where('name', 'like', "%{$search}%")));
            })->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.agents.index', ['agents' => $agents, 'search' => $request->string('search')->toString()]);
    }

    public function create(): View
    {
        return view('admin.agents.form', ['agent' => new Agent, 'cities' => City::query()->where('is_active', true)->orderBy('name')->get(), 'commission' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAgent($request);
        $agent = DB::transaction(function () use ($request, $data): Agent {
            $user = null;
            if ($request->boolean('create_login')) {
                $role = Role::query()->where('slug', 'agent')->firstOrFail();
                $user = User::query()->create(['name' => $data['full_name'], 'email' => $data['login_email'], 'password' => Hash::make($data['password']), 'role_id' => $role->id]);
            }
            $agent = Agent::query()->create($this->agentAttributes($data) + ['user_id' => $user?->id, 'agent_code' => 'AG-'.Str::upper(Str::random(8))]);
            $agent->cities()->syncWithPivotValues($data['city_ids'] ?? [], ['assigned_by' => $request->user()->id, 'assigned_at' => now()]);
            $agent->commissionSettings()->create($this->commissionAttributes($data));

            return $agent;
        });

        return redirect()->route('admin.agents.edit', $agent)->with('success', 'Agent created.');
    }

    public function edit(Agent $agent): View
    {
        return view('admin.agents.form', ['agent' => $agent->load('cities', 'user'), 'cities' => City::query()->where('is_active', true)->orderBy('name')->get(), 'commission' => $agent->commissionSettings()->latest()->first()]);
    }

    public function update(Request $request, Agent $agent): RedirectResponse
    {
        $data = $this->validateAgent($request, $agent);
        DB::transaction(function () use ($request, $agent, $data): void {
            $agent->update($this->agentAttributes($data));
            $agent->cities()->syncWithPivotValues($data['city_ids'] ?? [], ['assigned_by' => $request->user()->id, 'assigned_at' => now()]);
            if ($agent->user !== null) {
                $agent->user->update(['name' => $data['full_name'], 'email' => $data['login_email'] ?? $agent->user->email]);
                if (! empty($data['password'])) {
                    $agent->user->update(['password' => Hash::make($data['password'])]);
                }
            } elseif ($request->boolean('create_login')) {
                $role = Role::query()->where('slug', 'agent')->firstOrFail();
                $user = User::query()->create(['name' => $data['full_name'], 'email' => $data['login_email'], 'password' => Hash::make($data['password']), 'role_id' => $role->id]);
                $agent->update(['user_id' => $user->id]);
            }
            $agent->commissionSettings()->where('is_active', true)->update(['is_active' => false]);
            $agent->commissionSettings()->create($this->commissionAttributes($data));
        });

        return redirect()->route('admin.agents.index')->with('success', 'Agent updated.');
    }

    public function bookings(Agent $agent): View
    {
        $bookings = $agent->bookings()->with(['tour', 'passengers', 'agentCommission'])->latest()->paginate(20);

        return view('admin.agents.bookings', compact('agent', 'bookings'));
    }

    public function cities(): View
    {
        return view('admin.agents.cities', ['cities' => City::query()->withCount('agents')->orderBy('name')->get()]);
    }

    public function storeCity(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'state' => ['nullable', 'string', 'max:255']]);
        City::query()->firstOrCreate(['name' => $data['name'], 'state' => $data['state'] ?? null]);

        return redirect()->route('admin.agents.cities')->with('success', 'City saved.');
    }

    private function validateAgent(Request $request, ?Agent $agent = null): array
    {
        $needsLogin = $request->boolean('create_login') || $agent?->user !== null;

        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('agents', 'email')->ignore($agent?->id)],
            'mobile_number' => ['required', 'string', 'max:30'], 'alternate_mobile' => ['nullable', 'string', 'max:30'], 'date_of_birth' => ['nullable', 'date'], 'gender' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'], 'registered_city_id' => ['nullable', 'exists:cities,id'], 'state' => ['nullable', 'string', 'max:255'], 'pincode' => ['nullable', 'string', 'max:20'],
            'agency_name' => ['nullable', 'string', 'max:255'], 'agency_type' => ['required', Rule::in(['individual', 'travel_agency', 'booking_counter', 'travel_partner', 'other'])],
            'business_address' => ['nullable', 'string'], 'gst_number' => ['nullable', 'string', 'max:255'], 'pan_number' => ['nullable', 'string', 'max:255'], 'business_phone' => ['nullable', 'string', 'max:30'], 'business_email' => ['nullable', 'email', 'max:255'], 'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])], 'city_ids' => ['nullable', 'array'], 'city_ids.*' => ['integer', 'exists:cities,id'],
            'create_login' => ['nullable', 'boolean'], 'login_email' => [$needsLogin && $agent?->user === null ? 'required' : 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($agent?->user_id)],
            'password' => [$needsLogin && $agent?->user === null ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'commission_type' => ['required', Rule::in(['percentage', 'per_seat', 'per_booking'])], 'commission_value' => ['required', 'numeric', 'min:0'],
            'calculation_basis' => ['required', Rule::in(['base_ticket_amount', 'ticket_excluding_tax_fees'])], 'eligibility_rule' => ['required', Rule::in(['confirmed', 'confirmed_and_paid'])],
        ]);
    }

    private function agentAttributes(array $data): array
    {
        return array_intersect_key($data, array_flip(['full_name', 'email', 'mobile_number', 'alternate_mobile', 'date_of_birth', 'gender', 'address', 'registered_city_id', 'state', 'pincode', 'agency_name', 'agency_type', 'business_address', 'gst_number', 'pan_number', 'business_phone', 'business_email', 'description', 'notes', 'status']));
    }

    private function commissionAttributes(array $data): array
    {
        return ['commission_type' => $data['commission_type'], 'commission_value' => $data['commission_value'], 'calculation_basis' => $data['calculation_basis'], 'eligibility_rule' => $data['eligibility_rule'], 'is_active' => true, 'effective_from' => now()->toDateString()];
    }
}
