<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverTripStatusLog;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $driver = $request->user()->driver;
        $todayTours = $this->assignedTours($driver)->whereDate('departure_date', today())->orderBy('departure_time')->get();
        $upcomingTours = $this->assignedTours($driver)->whereDate('departure_date', '>', today())->orderBy('departure_date')->orderBy('departure_time')->limit(10)->get();
        $recentTours = $this->assignedTours($driver)->whereIn('status', ['completed', 'cancelled'])->orderByDesc('departure_date')->limit(10)->get();

        return view('driver.dashboard', [
            'driver' => $driver,
            'todayTours' => $todayTours,
            'upcomingTours' => $upcomingTours,
            'recentTours' => $recentTours,
            'counts' => [
                'today' => $this->assignedTours($driver)->whereDate('departure_date', today())->count(),
                'upcoming' => $this->assignedTours($driver)->whereDate('departure_date', '>', today())->count(),
                'ongoing' => $this->assignedTours($driver)->whereIn('status', ['boarding', 'in_progress', 'delayed'])->count(),
                'completed' => $this->assignedTours($driver)->where('status', 'completed')->count(),
                'total' => $this->assignedTours($driver)->count(),
            ],
        ]);
    }

    public function tours(Request $request): View
    {
        $tours = $this->assignedTours($request->user()->driver)->orderBy('departure_date')->orderBy('departure_time')->paginate(15);

        return view('driver.tours', compact('tours'));
    }

    public function show(Request $request, Tour $tour): View
    {
        $this->authorizeTour($request, $tour);
        $tour->load(['bus.amenities.category', 'stops', 'primaryDriver', 'secondaryDriver', 'driverStatusLogs' => fn ($query) => $query->latest('changed_at')]);
        $passengers = $tour->bookings()->whereIn('booking_status', ['confirmed', 'cancellation_requested'])
            ->with(['passengers', 'boardingPoint', 'droppingPoint'])
            ->get()->flatMap(fn ($booking) => $booking->passengers->map(fn ($passenger) => [
                'name' => $passenger->passenger_name,
                'seat' => $passenger->seat_number_snapshot,
                'boarding' => $booking->boardingPoint?->stop_name,
                'dropping' => $booking->droppingPoint?->stop_name,
                'contact' => config('drivers.show_passenger_contact', false) ? $passenger->contact_number : null,
            ]));

        return view('driver.tour', compact('tour', 'passengers'));
    }

    public function updateStatus(Request $request, Tour $tour): RedirectResponse
    {
        $this->authorizeTour($request, $tour);
        $validated = $request->validate([
            'action' => ['required', Rule::in(['acknowledge', 'ready', 'start', 'delay', 'complete'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'delay_reason' => ['nullable', 'required_if:action,delay', 'string', 'max:500'],
            'expected_delay_minutes' => ['nullable', 'required_if:action,delay', 'integer', 'between:1,10080'],
        ]);

        $transition = match ($validated['action']) {
            'acknowledge' => ['assigned', 'acknowledged'],
            'ready' => ['acknowledged', 'ready_for_departure'],
            'start' => [['ready_for_departure', 'delayed'], 'in_progress'],
            'delay' => [['assigned', 'acknowledged', 'ready_for_departure', 'in_progress'], 'delayed'],
            'complete' => [['in_progress', 'delayed'], 'completed'],
        };
        $allowedFrom = (array) $transition[0];
        $currentStatus = $tour->driver_trip_status ?? 'assigned';
        if (! in_array($currentStatus, $allowedFrom, true)) {
            return back()->withErrors(['action' => 'This trip status change is not allowed.']);
        }

        $status = $transition[1];
        $driver = $request->user()->driver;
        $attributes = [
            'driver_trip_status' => $status,
        ];
        if ($status === 'in_progress') {
            $attributes['actual_started_at'] = now();
        }
        if ($status === 'completed') {
            $attributes['actual_completed_at'] = now();
        }
        $tour->forceFill($attributes)->save();
        $log = new DriverTripStatusLog([
            'status' => $status,
            'notes' => $validated['notes'] ?? null,
            'delay_reason' => $validated['delay_reason'] ?? null,
            'expected_delay_minutes' => $validated['expected_delay_minutes'] ?? null,
            'changed_at' => now(),
        ]);
        $log->tour()->associate($tour);
        $log->driver()->associate($driver);
        $log->save();

        return back()->with('success', 'Trip status updated.');
    }

    public function profile(Request $request): View
    {
        return view('driver.profile', ['driver' => $request->user()->driver]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate(['mobile_number' => ['required', 'string', 'max:30'], 'alternate_mobile' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:2000'], 'city' => ['nullable', 'string', 'max:100'], 'state' => ['nullable', 'string', 'max:100'], 'pincode' => ['nullable', 'string', 'max:20']]);
        $request->user()->driver->update($validated);

        return back()->with('success', 'Profile updated.');
    }

    private function assignedTours(Driver $driver): Builder
    {
        return Tour::query()->with(['bus', 'primaryDriver', 'secondaryDriver'])
            ->where(fn (Builder $query) => $query->where('primary_driver_id', $driver->user_id)->orWhere('secondary_driver_id', $driver->user_id));
    }

    private function authorizeTour(Request $request, Tour $tour): void
    {
        abort_unless((int) $tour->primary_driver_id === (int) $request->user()->id || (int) $tour->secondary_driver_id === (int) $request->user()->id, 404);
    }
}
