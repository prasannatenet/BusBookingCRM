<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): View
    {
        $applyBookingFilters = function (Builder|HasMany $query) use ($request): void {
            $query->where(function (Builder $bookings): void {
                $bookings->whereNotIn('booking_status', ['awaiting_payment', 'cancelled', 'expired'])
                    ->orWhere(fn (Builder $agentBookings) => $agentBookings->whereIn('booking_status', ['awaiting_payment', 'awaiting_admin_confirmation'])->where('booking_source', 'agent'));
            })
                ->when($request->filled('search'), fn (Builder|HasMany $bookings) => $bookings->where(fn (Builder $bookings) => $bookings
                    ->where('booking_reference', 'like', '%'.$request->string('search')->toString().'%')
                    ->orWhere('customer_name', 'like', '%'.$request->string('search')->toString().'%')
                    ->orWhere('customer_email', 'like', '%'.$request->string('search')->toString().'%')
                    ->orWhere('customer_phone', 'like', '%'.$request->string('search')->toString().'%')))
                ->when($request->filled('agent_id'), fn (Builder|HasMany $bookings) => $bookings->where('agent_id', $request->integer('agent_id')))
                ->when($request->filled('status'), fn (Builder|HasMany $bookings) => $bookings->where('booking_status', $request->string('status')->toString()))
                ->when($request->filled('payment_status'), fn (Builder|HasMany $bookings) => $bookings->where('payment_status', $request->string('payment_status')->toString()))
                ->when($request->filled('date_from'), fn (Builder|HasMany $bookings) => $bookings->whereDate('created_at', '>=', $request->string('date_from')->toString()))
                ->when($request->filled('date_to'), fn (Builder|HasMany $bookings) => $bookings->whereDate('created_at', '<=', $request->string('date_to')->toString()));
        };

        $startedAt = now();
        $tours = Tour::query()->where('status', '!=', 'cancelled')
            ->where(function (Builder $query) use ($startedAt): void {
                $query->whereNotNull('actual_started_at')
                    ->orWhereRaw('TIMESTAMP(departure_date, departure_time) > ?', [$startedAt->toDateTimeString()]);
            })
            ->with(['bus', 'seatInventories' => fn (HasMany $seats) => $seats->orderBy('deck_number')->orderBy('seat_number'), 'bookings' => function (HasMany $bookings) use ($applyBookingFilters): void {
                $applyBookingFilters($bookings);
                $bookings->with(['passengers', 'payments.paymentGateway', 'cancellations', 'agent', 'boardingPoint', 'droppingPoint'])->latest();
            }])
            ->when($request->filled('tour_id'), fn (Builder $query) => $query->whereKey($request->integer('tour_id')))
            ->orderByDesc('departure_date')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.bookings.index', ['tours' => $tours, 'tourOptions' => Tour::query()->orderByDesc('departure_date')->get(['id', 'tour_name']), 'statuses' => Booking::query()->distinct()->orderBy('booking_status')->pluck('booking_status'), 'paymentStatuses' => Booking::query()->distinct()->orderBy('payment_status')->pluck('payment_status'), 'agents' => Agent::query()->orderBy('full_name')->get(['id', 'full_name', 'agent_code'])]);
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', ['booking' => $booking->load(['tour.bus', 'passengers.seat', 'payments.paymentGateway', 'cancellations', 'agent', 'creator', 'agentCommission', 'boardingPoint', 'droppingPoint'])]);
    }

    public function create(): View
    {
        return view('admin.bookings.create', ['tours' => Tour::query()->where('status', 'published')->whereDate('departure_date', '>=', today())->with('seatInventories')->orderBy('departure_date')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['tour_id' => ['required', 'exists:tours,id'], 'seat_ids' => ['required', 'array', 'min:1', 'max:6'], 'seat_ids.*' => ['required', 'integer', 'distinct'], 'customer_name' => ['required', 'string', 'max:120'], 'customer_email' => ['required', 'email', 'max:190'], 'customer_phone' => ['required', 'string', 'max:30'], 'passenger_names' => ['required', 'array'], 'passenger_names.*' => ['required', 'string', 'max:120'], 'ages' => ['required', 'array'], 'ages.*' => ['required', 'integer', 'min:1', 'max:120']]);
        $tour = Tour::query()->findOrFail($data['tour_id']);
        $sessionKey = hash('sha256', $request->session()->getId());
        $this->bookings->lockSeats($tour, $data['seat_ids'], $sessionKey, null);
        $passengers = [];
        foreach (array_values($data['seat_ids']) as $index => $id) {
            $passengers[] = ['seat_id' => (int) $id, 'passenger_name' => $data['passenger_names'][$index], 'age' => $data['ages'][$index], 'gender' => $request->input("genders.$index", 'other')];
        }
        $booking = $this->bookings->createBooking($tour, [...$data, 'passengers' => $passengers], $sessionKey, null, 'admin');
        $this->bookings->recordOfflinePayment($booking, 'cash');
        $advanceAmount = (float) $booking->amount_due_at_booking;

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Offline booking confirmed. Advance collected: '.$booking->currency.' '.number_format($advanceAmount, 2).'. Remaining balance: '.$booking->currency.' '.number_format(max(0, (float) $booking->total_amount - $advanceAmount), 2).'.');
    }

    public function action(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:record_cash,confirm_agent_deposit,confirm_remaining,approve_cancellation,deny_cancellation,confirm_refund,complete'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required_if:action,confirm_remaining', 'nullable', 'in:cash,upi,bank_transfer,other'],
            'transaction_id' => ['nullable', 'string', 'max:255', 'unique:booking_payments,transaction_id'],
        ]);
        if ($data['action'] === 'record_cash') {
            $this->bookings->recordOfflinePayment($booking, 'cash');
        } elseif ($data['action'] === 'confirm_agent_deposit') {
            $amount = $this->bookings->confirmAgentDepositPayment($booking);

            return back()->with('success', 'Agent deposit of '.$booking->currency.' '.number_format($amount, 2).' confirmed. Booking is now confirmed.');
        } elseif ($data['action'] === 'confirm_remaining') {
            $amount = $this->bookings->recordRemainingBalancePayment($booking, $data['payment_method'], $data['transaction_id'] ?? null);

            return back()->with('success', 'Remaining payment of '.$booking->currency.' '.number_format($amount, 2).' recorded as received.');
        } elseif ($data['action'] === 'approve_cancellation') {
            $this->bookings->approveCancellation($booking, $data['admin_notes'] ?? null);
        } elseif ($data['action'] === 'deny_cancellation') {
            $this->bookings->denyCancellation($booking, $data['admin_notes'] ?? null);
        } elseif ($data['action'] === 'confirm_refund') {
            $this->bookings->confirmRefund($booking);
        } else {
            $booking->update(['booking_status' => 'completed']);
        }

        return back()->with('success', 'Booking updated.');
    }
}
