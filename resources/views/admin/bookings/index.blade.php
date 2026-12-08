@extends('admin.layouts.app')
@section('title', 'Booking Management')
@section('content')
    <div class="admin-page-heading">
        <div><span class="admin-eyebrow">OPERATIONS</span>
            <h1>Booking Management</h1>
        </div><a class="admin-button" href="{{ route('admin.bookings.create') }}">Create offline booking</a>
    </div>
    <form class="admin-filter-bar booking-filter" method="get"><input name="search" placeholder="Reference, name or phone"
            value="{{ request('search') }}"><select name="tour_id">
            <option value="">All tours</option>@foreach($tours as $tour)
                <option value="{{ $tour->id }}" @selected(request('tour_id') == $tour->id)>{{ $tour->tour_name }}</option>
            @endforeach
        </select><select name="status">
            <option value="">All statuses</option>@foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>
            {{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach
        </select><select name="agent_id"><option value="">All agents</option>@foreach($agents as $agent)<option value="{{ $agent->id }}" @selected(request('agent_id') == $agent->id)>{{ $agent->full_name }} · {{ $agent->agent_code }}</option>@endforeach</select><input type="date" name="date_from" value="{{ request('date_from') }}"><input type="date" name="date_to"
            value="{{ request('date_to') }}"><button class="admin-button">Filter</button></form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Customer</th>
                    <th>Tour / journey</th>
                    <th>Bus</th>
                    <th>Seats</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Source / Agent</th>
                    <th>Status</th>
                    <th>Booked</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>@forelse($bookings as $booking)
                <tr>
                    <td>{{ $booking->booking_reference }}</td>
                    <td>{{ $booking->customer_name }}<small>{{ $booking->customer_phone }}</small></td>
                    <td>{{ $booking->tour->tour_name }}<small>{{ $booking->tour->departure_date->format('d M Y') }}</small>
                    </td>
                    <td>{{ $booking->tour->bus->registration_number ?? 'â€”' }}</td>
                    <td>{{ $booking->passengers->pluck('seat_number_snapshot')->join(', ') }}</td>
                    <td>₹{{ number_format((float) $booking->total_amount, 2) }}</td>
                    <td>{{ \Illuminate\Support\Str::headline($booking->payment_status) }}</td>
                    <td>{{ \Illuminate\Support\Str::headline($booking->booking_source) }}<small>{{ $booking->agent?->full_name ?? '—' }}</small></td>
                    <td>{{ \Illuminate\Support\Str::headline($booking->booking_status) }}</td>
                    <td>{{ $booking->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}">View</a></td>
            </tr>@empty<tr>
                    <td colspan="11">No bookings found.</td>
                </tr>@endforelse
            </tbody>
        </table>
</div>{{ $bookings->links() }}@endsection
