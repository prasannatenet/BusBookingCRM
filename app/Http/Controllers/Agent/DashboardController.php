<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentGateway;
use App\Models\Tour;
use App\Payments\Managers\PaymentGatewayManager;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user()->agent()->with('cities')->firstOrFail();
        $bookings = Booking::query()->where('agent_id', $agent->id);
        $stats = [
            'total' => (clone $bookings)->count(),
            'today' => (clone $bookings)->whereDate('created_at', today())->count(),
            'confirmed' => (clone $bookings)->where('booking_status', 'confirmed')->count(),
            'cancelled' => (clone $bookings)->where('booking_status', 'cancelled')->count(),
            'seats' => (clone $bookings)->withCount('passengers')->get()->sum('passengers_count'),
            'revenue' => (clone $bookings)->where('booking_status', 'confirmed')->sum('total_amount'),
            'commission' => $agent->commissions()->sum('commission_amount'),
            'pending_commission' => $agent->commissions()->whereIn('commission_status', ['pending', 'approved'])->sum('commission_amount'),
            'paid_commission' => $agent->commissions()->where('commission_status', 'paid')->sum('commission_amount'),
        ];
        $recentBookings = $agent->bookings()->with(['tour', 'passengers', 'agentCommission'])->latest()->limit(10)->get();
        $recentCommissions = $agent->commissions()->with('booking')->latest()->limit(10)->get();
        $cities = $agent->cities;
        $cityNames = $cities->pluck('name');
        $tours = Tour::query()->with('seatInventories')->where('status', 'published')->whereDate('journey_date', '>=', today())
            ->where(fn ($query) => $query->whereIn('source', $cityNames)->orWhereIn('destination', $cityNames)->orWhereHas('stops', fn ($stops) => $stops->whereIn('stop_name', $cityNames)))
            ->orderBy('journey_date')->limit(12)->get();

        return view('agent.dashboard', compact('agent', 'stats', 'recentBookings', 'recentCommissions', 'cities', 'tours'));
    }

    public function bookings(Request $request): View
    {
        $bookings = $request->user()->agent->bookings()->with(['tour', 'passengers', 'agentCommission'])->latest()->paginate(20);

        return view('agent.bookings.index', compact('bookings'));
    }

    public function createBooking(Request $request, PaymentGatewayManager $gatewayManager): View
    {
        $agent = $request->user()->agent()->with('cities')->firstOrFail();
        $cityNames = $agent->cities->pluck('name');
        $tours = Tour::query()->with(['seatInventories' => fn ($query) => $query->orderBy('deck_number')->orderBy('seat_number'), 'stops', 'pricingRules'])->where('status', 'published')->whereDate('journey_date', '>=', today())
            ->where(fn ($query) => $query->whereIn('source', $cityNames)->orWhereIn('destination', $cityNames)->orWhereHas('stops', fn ($stops) => $stops->whereIn('stop_name', $cityNames)))
            ->orderBy('journey_date')->get();

        $tourData = $tours->map(fn (Tour $tour): array => [
            'id' => $tour->id,
            'basePrice' => (float) $tour->base_price,
            'depositPercentage' => (float) $tour->online_payment_percentage,
            'currency' => strtoupper((string) ($tour->currency ?? 'INR')),
            'seats' => $tour->seatInventories->values()->map(fn ($seat, int $index): array => [
                'id' => $seat->id,
                'number' => $seat->seat_number,
                'type' => $seat->seat_type,
                'price' => $seat->price ?? $tour->base_price,
                'availability' => $seat->availability_status,
                'deck' => $seat->deck_number,
                'row' => (int) data_get($seat->layout_snapshot, 'row', intdiv($index, 4) + 1),
                'column' => (int) data_get($seat->layout_snapshot, 'column', ($index % 4) + 1),
                'layout' => $seat->layout_snapshot,
                'pricingCategory' => $seat->pricing_category,
            ])->values(),
            'pricingRules' => $tour->pricingRules->map(fn ($rule): array => [
                'boarding' => $rule->boarding_stop_id,
                'dropping' => $rule->dropping_stop_id,
                'seatType' => $rule->seat_type,
                'seatNumber' => $rule->seat_number,
                'pricingCategory' => $rule->pricing_category,
                'price' => (float) $rule->price,
            ])->all(),
            'stops' => $tour->stops->map(fn ($stop): array => [
                'id' => $stop->id,
                'name' => $stop->stop_name,
                'pickup' => $stop->pickup_enabled,
                'drop' => $stop->drop_enabled,
            ])->values(),
        ])->values();

        $paymentGateways = PaymentGateway::query()->where('is_active', true)->whereJsonContains('supported_currencies', 'INR')
            ->orderByDesc('is_default')->orderBy('display_order')->get()
            ->filter(fn (PaymentGateway $gateway): bool => $gatewayManager->implemented($gateway->driver))->values();

        return view('agent.bookings.create', compact('agent', 'tours', 'tourData', 'paymentGateways'));
    }

    public function storeBooking(Request $request, BookingService $bookingService, PaymentGatewayManager $gatewayManager): RedirectResponse
    {
        $data = $request->validate([
            'tour_id' => ['required', 'integer', 'exists:tours,id'], 'booking_city_id' => ['required', 'integer', 'exists:cities,id'],
            'seat_ids' => ['required', 'array', 'min:1', 'max:6'], 'seat_ids.*' => ['required', 'integer', 'distinct'],
            'customer_name' => ['required', 'string', 'max:120'], 'customer_email' => ['required', 'email', 'max:190'], 'customer_phone' => ['required', 'string', 'max:30'], 'alternate_phone' => ['nullable', 'string', 'max:30'],
            'passenger_names' => ['required', 'array'], 'passenger_names.*' => ['required', 'string', 'max:120'], 'ages' => ['required', 'array'], 'ages.*' => ['required', 'integer', 'min:1', 'max:120'], 'genders' => ['required', 'array'], 'genders.*' => ['required', 'in:male,female,other'],
            'boarding_point_id' => ['nullable', 'integer'], 'dropping_point_id' => ['nullable', 'integer'],
            'payment_gateway_id' => ['required', 'integer', 'exists:payment_gateways,id'],
            'advance_payment_confirmed' => ['accepted'],
        ]);
        $agent = $request->user()->agent()->with('cities')->firstOrFail();
        $city = $agent->cities->firstWhere('id', (int) $data['booking_city_id']);
        if ($city === null) {
            abort(403);
        }
        $tour = Tour::query()->with('stops')->where('status', 'published')->whereDate('journey_date', '>=', today())->findOrFail($data['tour_id']);
        $paymentGateway = PaymentGateway::query()->whereKey($data['payment_gateway_id'])->where('is_active', true)->firstOrFail();
        abort_unless(in_array($tour->currency ?? 'INR', $paymentGateway->supported_currencies ?? [], true), 422, 'The selected payment provider does not support this tour currency.');
        abort_unless($gatewayManager->implemented($paymentGateway->driver), 422, 'The selected payment provider is not available for online payments.');
        $hasAssignedOrigin = $tour->source === $city->name || $tour->stops->contains(fn ($stop) => $stop->stop_name === $city->name && $stop->pickup_enabled);
        if (! $hasAssignedOrigin) {
            throw ValidationException::withMessages(['booking_city_id' => 'This tour does not start from the selected assigned city.']);
        }
        foreach (['boarding_point_id' => 'pickup_enabled', 'dropping_point_id' => 'drop_enabled'] as $field => $flag) {
            if (! empty($data[$field]) && ! $tour->stops()->whereKey($data[$field])->where($flag, true)->exists()) {
                throw ValidationException::withMessages([$field => 'Choose a valid stop for this tour.']);
            }
        }
        if (count($data['passenger_names']) !== count($data['seat_ids']) || count($data['ages']) !== count($data['seat_ids']) || count($data['genders']) !== count($data['seat_ids'])) {
            throw ValidationException::withMessages(['seat_ids' => 'Enter passenger information for each selected seat.']);
        }
        $sessionKey = hash('sha256', 'agent:'.$agent->id.':'.$request->session()->getId().':'.Str::uuid());
        $bookingService->lockSeats($tour, $data['seat_ids'], $sessionKey, $request->user()->id);
        $passengers = [];
        foreach (array_values($data['seat_ids']) as $index => $seatId) {
            $passengers[] = ['seat_id' => (int) $seatId, 'passenger_name' => $data['passenger_names'][$index], 'age' => $data['ages'][$index], 'gender' => $data['genders'][$index]];
        }
        $booking = $bookingService->createBooking($tour, [...$data, 'passengers' => $passengers], $sessionKey, $request->user()->id, 'agent');
        $booking->update(['agent_id' => $agent->id, 'created_by_user_id' => $request->user()->id, 'booking_city_id' => $city->id]);
        DB::transaction(function () use ($agent, $booking): void {
            $setting = $agent->commissionSettings()->where('is_active', true)->latest()->first();
            if ($setting === null) {
                return;
            }
            $basisAmount = (float) $booking->subtotal;
            $commission = match ($setting->commission_type) {
                'percentage' => round($basisAmount * ((float) $setting->commission_value / 100), 2),
                'per_seat' => round((float) $setting->commission_value * $booking->passengers()->count(), 2),
                default => round((float) $setting->commission_value, 2),
            };
            $booking->agentCommission()->create([
                'agent_id' => $agent->id, 'commission_type' => $setting->commission_type,
                'commission_rate_snapshot' => $setting->commission_value, 'commission_basis_amount' => $basisAmount,
                'commission_amount' => $commission, 'commission_status' => 'pending',
                'earned_at' => $setting->eligibility_rule === 'confirmed' || $booking->payment_status === 'paid' ? now() : null,
            ]);
        });

        return redirect()->route('payments.checkout', [
            'booking' => $booking->booking_reference,
            'key' => Crypt::encryptString($sessionKey),
            'gateway_id' => $paymentGateway->id,
        ])->with('success', 'Pay the booking advance now. The booking will wait for admin confirmation after payment.');
    }

    public function tours(Request $request): View
    {
        $agent = $request->user()->agent()->with('cities')->firstOrFail();
        $tours = Tour::query()->with(['seatInventories', 'stops'])->where('status', 'published')
            ->whereDate('journey_date', '>=', today())
            ->where(function ($query) use ($agent): void {
                $cityNames = $agent->cities->pluck('name');
                $query->whereIn('source', $cityNames)->orWhereIn('destination', $cityNames)->orWhereHas('stops', fn ($stops) => $stops->whereIn('stop_name', $cityNames));
            })
            ->when($request->filled('journey_date'), fn ($query) => $query->whereDate('journey_date', $request->date('journey_date')))
            ->when($request->filled('city'), fn ($query) => $query->where(function ($query) use ($request): void {
                $query->where('source', $request->string('city')->toString())->orWhereHas('stops', fn ($stops) => $stops->where('stop_name', $request->string('city')->toString()));
            }))
            ->orderBy('journey_date')->paginate(20)->withQueryString();

        return view('agent.tours.index', compact('agent', 'tours'));
    }

    public function commissions(Request $request): View
    {
        $commissions = $request->user()->agent->commissions()->with(['booking.tour', 'booking'])->latest()->paginate(20);

        return view('agent.commissions.index', compact('commissions'));
    }

    public function cities(Request $request): View
    {
        $cities = $request->user()->agent->cities()->orderBy('name')->get();

        return view('agent.cities.index', compact('cities'));
    }
}
