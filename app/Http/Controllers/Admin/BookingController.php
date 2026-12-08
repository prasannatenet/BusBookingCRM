<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): View
    {
        $query = Booking::query()->with(['tour.bus', 'passengers', 'payments', 'agent'])->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('booking_reference', 'like', '%'.$request->search.'%')->orWhere('customer_name', 'like', '%'.$request->search.'%')->orWhere('customer_phone', 'like', '%'.$request->search.'%')))->when($request->filled('agent_id'), fn ($q) => $q->where('agent_id', $request->integer('agent_id')))->when($request->filled('tour_id'), fn ($q) => $q->where('tour_id', $request->integer('tour_id')))->when($request->filled('status'), fn ($q) => $q->where('booking_status', $request->status))->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))->latest();

        return view('admin.bookings.index', ['bookings' => $query->paginate(20)->withQueryString(), 'tours' => Tour::query()->orderByDesc('departure_date')->get(['id', 'tour_name']), 'statuses' => Booking::query()->distinct()->orderBy('booking_status')->pluck('booking_status'), 'agents' => Agent::query()->orderBy('full_name')->get(['id', 'full_name', 'agent_code'])]);
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', ['booking' => $booking->load(['tour.bus', 'passengers.seat', 'payments', 'cancellations', 'agent', 'creator', 'agentCommission'])]);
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

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Offline booking created and confirmed.');
    }

    public function action(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:record_cash,approve_cancellation,deny_cancellation,confirm_refund,complete'], 'reason' => ['nullable', 'string', 'max:1000'], 'admin_notes' => ['nullable', 'string', 'max:2000']]);
        if ($data['action'] === 'record_cash') {
            $this->bookings->recordOfflinePayment($booking, 'cash');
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
