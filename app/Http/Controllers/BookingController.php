<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\SeatLock;
use App\Models\Tour;
use App\Services\BookingService;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings, private readonly EmailNotificationService $emails) {}

    public function seats(Request $request, Tour $tour): Response
    {
        abort_unless($tour->status === 'published' && $tour->departure_date->gte(today()), 404);
        $request->session()->forget('booking.seat_ids');
        $this->bookings->releaseSessionLocks($this->sessionKey($request), $tour->id);
        $tour->load(['bus.seatLayouts', 'seatInventories' => fn ($query) => $query->orderBy('deck_number')->orderBy('seat_number'), 'stops']);
        $tour->seatInventories->each(function ($seat): void {
            if ($seat->availability_status === 'temporarily_blocked' && ! SeatLock::query()->where('tour_seat_inventory_id', $seat->id)->where('expires_at', '>', now())->exists() && ! $this->bookings->hasPaymentInProgressForSeat($seat->id)) {
                $seat->update(['availability_status' => 'available']);
            }
        });
        $tour->load(['seatInventories' => fn ($query) => $query->orderBy('deck_number')->orderBy('seat_number')]);

        $layoutDecks = $tour->bus->seatLayouts->map(fn ($layout) => [
            'deck_number' => $layout->deck_number,
            'layout_name' => $layout->layout_name,
            'rows' => (int) ($layout->layout_data['rows'] ?? 1),
            'columns' => (int) ($layout->layout_data['columns'] ?? 1),
            'items' => $layout->items(),
        ]);

        return response()
            ->view('bookings.seats', compact('tour', 'layoutDecks'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function lock(Request $request, Tour $tour): RedirectResponse
    {
        abort_unless($tour->status === 'published' && $tour->departure_date->gte(today()), 404);
        $data = $request->validate(['seat_ids' => ['required', 'array', 'min:1', 'max:6'], 'seat_ids.*' => ['required', 'integer', 'distinct']]);
        $this->bookings->lockSeats($tour, $data['seat_ids'], $this->sessionKey($request), $request->user()?->id);
        $request->session()->put('booking.seat_ids', array_map('intval', $data['seat_ids']));

        return redirect()->route('bookings.checkout', $tour);
    }

    public function checkout(Request $request, Tour $tour): View|RedirectResponse
    {
        $ids = array_values(array_unique(array_map('intval', $request->session()->get('booking.seat_ids', []))));
        if ($ids === [] || count($ids) > 6) {
            $request->session()->forget('booking.seat_ids');

            return redirect()->route('bookings.seats', $tour)->withErrors(['seats' => 'Select seats to continue.']);
        }
        $tour->load(['stops', 'seatInventories' => fn ($query) => $query->whereIn('id', $ids)]);
        if ($tour->seatInventories->count() !== count($ids)) {
            $request->session()->forget('booking.seat_ids');

            return redirect()->route('bookings.seats', $tour)->withErrors(['seats' => 'Your previous seat selection is no longer valid. Please select again.']);
        }

        $sessionKey = $this->sessionKey($request);
        $locks = SeatLock::query()
            ->where('tour_id', $tour->id)
            ->whereIn('tour_seat_inventory_id', $ids)
            ->where('session_key', $sessionKey)
            ->where('expires_at', '>', now())
            ->get(['expires_at']);
        if ($locks->count() !== count($ids) || $tour->seatInventories->contains(fn ($seat) => $seat->availability_status !== 'temporarily_blocked')) {
            $request->session()->forget('booking.seat_ids');

            return redirect()->route('bookings.seats', $tour)->withErrors(['seats' => 'Your seat hold expired. Please select your seats again.']);
        }
        $seatHoldExpiresAt = $locks->min('expires_at');

        $seatFares = $tour->seatInventories->mapWithKeys(fn ($seat) => [$seat->id => (float) ($seat->price ?? $tour->base_price)]);
        $tourPricingRules = $tour->pricingRules()->with(['boardingStop', 'droppingStop'])->get();
        $depositPercentage = (float) $tour->online_payment_percentage;

        $previewFare = function (?int $boardingPointId = null, ?int $droppingPointId = null) use ($tour, $tourPricingRules, $seatFares): float {
            return $tour->seatInventories->sum(function ($seat) use ($tour, $tourPricingRules, $seatFares, $boardingPointId, $droppingPointId): float {
                $rule = $tourPricingRules->filter(fn ($rule) => ($rule->boarding_stop_id === null || (int) $rule->boarding_stop_id === $boardingPointId)
                    && ($rule->dropping_stop_id === null || (int) $rule->dropping_stop_id === $droppingPointId)
                    && ($rule->seat_number === null || strcasecmp($rule->seat_number, $seat->seat_number) === 0)
                    && ($rule->seat_type === null || $rule->seat_type === $seat->seat_type)
                    && ($rule->pricing_category === null || $rule->pricing_category === $seat->pricing_category)
                )->sortByDesc(fn ($rule) => (int) ($rule->boarding_stop_id !== null) + (int) ($rule->dropping_stop_id !== null) + (int) ($rule->seat_number !== null) * 2 + (int) ($rule->seat_type !== null) + (int) ($rule->pricing_category !== null))->first();

                return (float) ($rule?->price ?? $tour->base_price) + $seatFares[$seat->id];
            });
        };

        return view('bookings.checkout', [
            'tour' => $tour,
            'seats' => $tour->seatInventories,
            'seatFares' => $seatFares,
            'tourPricingRules' => $tourPricingRules,
            'baseTourFare' => $previewFare(),
            'depositPercentage' => $depositPercentage,
            'depositAmount' => $tour->onlinePaymentAmount($previewFare()),
            'seatHoldExpiresAt' => $seatHoldExpiresAt,
            'routeFareMatrix' => $tour->stops->where('pickup_enabled', true)->flatMap(fn ($boarding) => $tour->stops->where('drop_enabled', true)->filter(fn ($dropping) => $dropping->stop_sequence > $boarding->stop_sequence)->map(fn ($dropping) => ['boarding' => $boarding, 'dropping' => $dropping, 'fare' => $previewFare($boarding->id, $dropping->id)]))->values(),
        ]);
    }

    public function store(Request $request, Tour $tour): RedirectResponse
    {
        $ids = array_values(array_unique(array_map('intval', $request->session()->get('booking.seat_ids', []))));
        if ($ids === [] || count($ids) > 6) {
            $request->session()->forget('booking.seat_ids');

            return redirect()->route('bookings.seats', $tour)->withErrors(['seats' => 'Please select seats before entering passenger details.']);
        }
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'], 'customer_email' => ['required', 'email', 'max:190'],
            'customer_phone' => ['required', 'string', 'max:30'], 'alternate_phone' => ['nullable', 'string', 'max:30'],
            'boarding_point_id' => ['nullable', 'integer'], 'dropping_point_id' => ['nullable', 'integer'],
            'passengers' => ['required', 'array', 'size:'.count($ids)], 'passengers.*.seat_id' => ['required', 'integer', 'distinct', 'in:'.implode(',', $ids)],
            'passengers.*.passenger_name' => ['required', 'string', 'max:120'], 'passengers.*.age' => ['required', 'integer', 'min:1', 'max:120'],
            'passengers.*.gender' => ['required', 'in:male,female,other'], 'passengers.*.contact_number' => ['nullable', 'string', 'max:30'],
        ]);
        if (collect($data['passengers'])->pluck('seat_id')->map(fn ($id) => (int) $id)->sort()->values()->all() !== collect($ids)->map(fn ($id) => (int) $id)->sort()->values()->all()) {
            return back()->withErrors(['passengers' => 'Passenger details must match every selected seat.'])->withInput();
        }
        $validLocks = SeatLock::query()->where('tour_id', $tour->id)->whereIn('tour_seat_inventory_id', $ids)->where('session_key', $this->sessionKey($request))->where('expires_at', '>', now())->count();
        if ($validLocks !== count($ids)) {
            $request->session()->forget('booking.seat_ids');
            $this->notifySeatFailure($tour, $data, $ids, 'The seat hold expired before checkout was completed.');

            return redirect()->route('bookings.seats', $tour)->withErrors(['seats' => 'Time out: your 10-minute seat hold expired. Please select your seats again.']);
        }
        try {
            $booking = $this->bookings->createBooking($tour, $data, $this->sessionKey($request), $request->user()?->id);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            if (is_string($message) && preg_match('/seat|hold|available/i', $message)) {
                $this->notifySeatFailure($tour, $data, $ids, 'The selected seats were no longer available to complete this booking.');
            }
            throw $exception;
        }
        $request->session()->forget('booking.seat_ids');

        return redirect()->route('bookings.show', ['booking' => $booking->booking_reference, 'key' => Crypt::encryptString($this->sessionKey($request))]);
    }

    public function show(Request $request, string $booking): View
    {
        $record = Booking::query()->where('booking_reference', $booking)->with(['tour.bus', 'passengers.seat', 'payments', 'cancellations'])->firstOrFail();
        abort_unless($this->authorized($request, $record), 403);

        return view('bookings.show', ['booking' => $record, 'accessKey' => $request->query('key')]);
    }

    public function ticket(Request $request, string $booking): View
    {
        $record = Booking::query()->where('booking_reference', $booking)->with(['tour.bus', 'passengers.seat', 'boardingPoint', 'droppingPoint'])->firstOrFail();
        abort_unless($record->booking_status === 'confirmed' && $this->authorized($request, $record), 404);

        return view('bookings.ticket', ['booking' => $record]);
    }

    public function confirm(Request $request, string $booking): RedirectResponse
    {
        $record = Booking::query()->where('booking_reference', $booking)->firstOrFail();
        abort_unless($this->authorized($request, $record), 403);

        return redirect()->route('payments.checkout', ['booking' => $record->booking_reference, 'key' => $request->query('key')]);
    }

    public function cancel(Request $request, string $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $record = Booking::query()->where('booking_reference', $booking)->firstOrFail();
        abort_unless($request->user() && $record->user_id === $request->user()->id, 403);
        $this->bookings->cancel($record, $data['reason'], $request->user()->id);

        return back()->with('success', 'Cancellation request sent for admin review.');
    }

    public function mine(Request $request): View
    {
        return view('bookings.mine', ['bookings' => Booking::query()->where('user_id', $request->user()->id)->with(['tour', 'passengers', 'payments'])->latest()->paginate(15)]);
    }

    private function sessionKey(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    private function notifySeatFailure(Tour $tour, array $data, array $seatIds, string $reason): void
    {
        try {
            $seats = $tour->seatInventories()->whereIn('id', $seatIds)->pluck('seat_number')->all();
            $this->emails->seatBookingFailed($tour, $data['customer_email'], $data['customer_name'], $seats, $reason);
        } catch (Throwable) {
            // Notification storage or delivery must not affect checkout.
        }
    }

    private function authorized(Request $request, Booking $booking): bool
    {
        if ($request->hasValidSignature()) {
            return true;
        }
        if ($request->user() && $booking->user_id === $request->user()->id) {
            return true;
        }
        if (! $request->query('key')) {
            return false;
        }
        try {
            return hash_equals($booking->access_token_hash ?? '', hash('sha256', Crypt::decryptString($request->query('key'))));
        } catch (Throwable) {
            return false;
        }
    }
}
