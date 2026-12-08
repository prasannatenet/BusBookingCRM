@extends('admin.layouts.app')
@section('title', 'Agent Bookings')
@section('page-title', 'Agent Bookings')
@section('content')
<h2 class="h4">Bookings by {{ $agent->full_name }}</h2><div class="table-responsive"><table class="table table-hover bg-white"><thead><tr><th>Reference</th><th>Customer</th><th>Tour</th><th>Seats</th><th>Amount</th><th>Booking Status</th><th>Commission</th></tr></thead><tbody>@forelse($bookings as $booking)<tr><td>{{ $booking->booking_reference }}</td><td>{{ $booking->customer_name }}<div class="small text-muted">{{ $booking->customer_phone }}</div></td><td>{{ $booking->tour?->tour_name }}</td><td>{{ $booking->passengers->pluck('seat_number_snapshot')->join(', ') }}</td><td>{{ $booking->currency }} {{ number_format((float)$booking->total_amount, 2) }}</td><td>{{ str($booking->booking_status)->title() }}</td><td>{{ $booking->agentCommission?->commission_amount ?? '—' }}</td></tr>@empty<tr><td colspan="7" class="text-center py-4">No bookings recorded.</td></tr>@endforelse</tbody></table></div>{{ $bookings->links() }}
@endsection
