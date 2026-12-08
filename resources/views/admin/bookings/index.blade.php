@extends('admin.layouts.app')
@section('title', 'Booking Management')
@section('content')
    <div class="admin-page-heading">
        <div><span class="admin-eyebrow">OPERATIONS</span>
            <h1>Booking Management</h1>
            <p>All upcoming and in-progress tours, their confirmed bookings, and live seat availability.</p>
        </div>
        <a class="admin-button" href="{{ route('admin.bookings.create') }}">Create offline booking</a>
    </div>
    <form class="admin-filter-bar booking-filter" method="GET">
        <input name="search" placeholder="Reference, customer, email or phone" value="{{ request('search') }}">
        <select name="tour_id">
            <option value="">All tours</option>@foreach($tourOptions as $tourOption)
                <option value="{{ $tourOption->id }}" @selected(request('tour_id') == $tourOption->id)>
            {{ $tourOption->tour_name }}</option>@endforeach
        </select>
        <select name="status">
            <option value="">All booking statuses</option>@foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>
            {{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach
        </select>
        <select name="payment_status">
            <option value="">All payment statuses</option>@foreach($paymentStatuses as $status)
                <option value="{{ $status }}" @selected(request('payment_status') === $status)>
            {{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach
        </select>
        <select name="agent_id">
            <option value="">All agents</option>@foreach($agents as $agent)
                <option value="{{ $agent->id }}" @selected(request('agent_id') == $agent->id)>{{ $agent->full_name }} ·
            {{ $agent->agent_code }}</option>@endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" aria-label="Booked from">
        <input type="date" name="date_to" value="{{ request('date_to') }}" aria-label="Booked until">
        <button class="admin-button">Filter</button>
    </form>

    @forelse($tours as $tour)
        @php
            $tourTotal = (float) $tour->bookings->sum('total_amount');
            $tourPaid = (float) $tour->bookings->sum(fn($booking) => $booking->amountPaid());
            $tourRemaining = (float) $tour->bookings->sum(fn($booking) => $booking->amountRemaining());
            $seatGroups = $tour->seatInventories->groupBy('deck_number');
            $seatPassengerMap = $tour->bookings->flatMap(fn ($booking) => $booking->passengers)->keyBy('tour_seat_inventory_id');
        @endphp
        <details class="dashboard-panel mb-4 tour-booking-details">
            <summary class="tour-booking-summary">
                <span class="tour-summary-icon"><i class="bi bi-bus-front" aria-hidden="true"></i></span>
                <span class="tour-summary-main"><strong>{{ $tour->tour_name }}</strong><small>{{ $tour->departure_date?->format('D, d M Y') }} · {{ $tour->departure_time }}</small></span>
                <span class="tour-summary-bus"><small>BUS</small><strong>{{ $tour->bus?->bus_name ?? 'Not assigned' }}</strong></span>
                <span class="tour-summary-action">Details <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
            </summary>
            <div class="tour-booking-expanded">
            <div class="panel-heading d-none">
                <div>
                    <h2 id="tour-{{ $tour->id }}-bookings">{{ $tour->tour_name }}</h2>
                    <p>{{ $tour->source }} → {{ $tour->destination }} · {{ $tour->departure_date?->format('D, d M Y') }} ·
                        {{ $tour->departure_time }} · Bus {{ $tour->bus?->registration_number ?? 'Not assigned' }}</p>
                </div>
                <span class="panel-icon panel-icon-blue"><i class="bi bi-bus-front" aria-hidden="true"></i></span>
            </div>
            <div class="booking-summary-grid mb-3">
                <div class="booking-summary-item"><span class="summary-dot summary-blue"></span><span
                        class="summary-copy"><strong>{{ $tour->bookings->count() }}</strong><small>Bookings</small></span></div>
                <div class="booking-summary-item"><span class="summary-dot summary-green"></span><span
                        class="summary-copy"><strong>₹{{ number_format($tourTotal, 2) }}</strong><small>Total
                            payable</small></span></div>
                <div class="booking-summary-item"><span class="summary-dot summary-green"></span><span
                        class="summary-copy"><strong>₹{{ number_format($tourPaid, 2) }}</strong><small>Amount
                            paid</small></span></div>
                <div class="booking-summary-item"><span class="summary-dot summary-amber"></span><span
                        class="summary-copy"><strong>₹{{ number_format($tourRemaining, 2) }}</strong><small>Remaining</small></span>
                </div>
            </div>
            <div class="booking-summary-item mb-3"><span class="summary-dot summary-blue"></span><span class="summary-copy"><strong>{{ $tour->seatInventories->where('availability_status', 'booked')->count() }} / {{ $tour->seatInventories->count() }}</strong><small>Seats booked</small></span></div>
            <details class="tour-seat-layout-panel mb-4">
                <summary>Bus seat layout · {{ $tour->seatInventories->where('availability_status', 'booked')->count() }} booked · {{ $tour->seatInventories->where('availability_status', 'available')->count() }} available</summary>
                @forelse ($seatGroups as $deckNumber => $seats)
                    <div class="tour-seat-deck"><strong>{{ $seatGroups->count() > 1 ? 'Deck '.$deckNumber : 'Seats' }}</strong><div class="tour-seat-layout-grid">
                        @foreach ($seats as $seat)
                            @php($isBooked = $seat->availability_status === 'booked' || $seatPassengerMap->has($seat->id))
                            <span class="tour-seat-chip {{ $isBooked ? 'is-booked' : 'is-available' }}" title="{{ $isBooked ? 'Booked by '.($seatPassengerMap->get($seat->id)?->passenger_name ?? 'passenger') : ucfirst(str_replace('_', ' ', $seat->availability_status)) }}"><strong>{{ $seat->seat_number }}</strong><small>{{ $isBooked ? 'Booked' : ($seat->availability_status === 'available' ? 'Available' : ucfirst(str_replace('_', ' ', $seat->availability_status))) }}</small></span>
                        @endforeach
                    </div></div>
                @empty
                    <p class="text-muted mb-0">No seat inventory is configured for this tour.</p>
                @endforelse
            </details>
            <div class="table-responsive">
                <table class="table recent-bookings-table align-middle">
                    <thead>
                        <tr>
                            <th>Booking / customer</th>
                            <th>Passengers / seats</th>
                            <th>Boarding / drop</th>
                            <th>Fare</th>
                            <th>Paid</th>
                            <th>Remaining</th>
                            <th>Payment</th>
                            <th>Source / Agent</th>
                            <th>Booking status</th>
                            <th>Booked</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tour->bookings as $booking)
                            <tr>
                                <td class="booking-id">
                                    {{ $booking->booking_reference }}<br><small>{{ $booking->customer_name }}</small><br><small>{{ $booking->customer_phone }}</small><br><small>{{ $booking->customer_email }}</small>
                                </td>
                                <td>@forelse($booking->passengers as $passenger)
                                    <div>{{ $passenger->passenger_name }} <span class="text-muted">· {{ $passenger->age }} ·
                                            {{ \Illuminate\Support\Str::headline($passenger->gender) }} · Seat
                                {{ $passenger->seat_number_snapshot }}</span></div>@empty<span class="text-muted">No
                                            passenger details</span>@endforelse
                                </td>
                                <td>{{ $booking->boardingPoint?->stop_name ?? 'Tour origin' }}<small>to
                                        {{ $booking->droppingPoint?->stop_name ?? 'Tour destination' }}</small></td>
                                <td><strong>₹{{ number_format((float) $booking->total_amount, 2) }}</strong><small>Due at booking:
                                        ₹{{ number_format((float) $booking->amount_due_at_booking, 2) }}</small></td>
                                <td class="text-success fw-semibold">₹{{ number_format($booking->amountPaid(), 2) }}</td>
                                <td class="{{ $booking->amountRemaining() > 0 ? 'text-warning fw-semibold' : 'text-success' }}">
                                    ₹{{ number_format($booking->amountRemaining(), 2) }}</td>
                                <td>{{ \Illuminate\Support\Str::headline($booking->payment_status) }}@foreach($booking->payments as $payment)<small>{{ \Illuminate\Support\Str::headline($payment->payment_method) }}
                                    · {{ \Illuminate\Support\Str::headline($payment->payment_status) }} ·
                                ₹{{ number_format((float) $payment->amount, 2) }}</small>@endforeach</td>
                                <td>{{ \Illuminate\Support\Str::headline($booking->booking_source) }}<small>{{ $booking->agent?->full_name ?? '—' }}</small>
                                </td>
                                <td>{{ $booking->booking_source === 'agent' && in_array($booking->booking_status, ['awaiting_payment', 'awaiting_admin_confirmation'], true) ? 'Awaiting agent advance confirmation' : \Illuminate\Support\Str::headline($booking->booking_status) }}</td>
                                <td>{{ $booking->created_at?->format('d M Y, H:i') }}</td>
                                <td><a class="dashboard-text-link" href="{{ route('admin.bookings.show', $booking) }}">Details <i
                                            class="bi bi-arrow-right"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="panel-note mb-0"><i class="bi bi-info-circle" aria-hidden="true"></i> Passenger document requirements are
                not configured or tracked in the current booking system.</p>
            </div>
        </details>
    @empty
        <section class="dashboard-panel">
            <div class="empty-bookings"><strong>No matching tour bookings</strong><small>Try changing your filters or create an
                    offline booking.</small></div>
        </section>
    @endforelse
    {{ $tours->links() }}
@endsection



