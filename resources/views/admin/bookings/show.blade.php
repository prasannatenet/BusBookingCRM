@extends('admin.layouts.app')
@section('title', 'Booking '.$booking->booking_reference)
@section('content')
<div class="admin-page-heading">
    <div><span class="admin-eyebrow">BOOKING DETAILS</span><h1>{{ $booking->booking_reference }}</h1></div>
    <a class="admin-button admin-button-secondary" href="{{ route('admin.bookings.index') }}">Back to bookings</a>
</div>
<section class="admin-detail-card mb-4">
    <h2>{{ $booking->tour->tour_name }}</h2>
    <p>{{ $booking->customer_name }} · {{ $booking->customer_email }} · {{ $booking->customer_phone }}</p>
    <p>{{ $booking->tour->departure_date?->format('d M Y') }} · {{ $booking->tour->bus?->registration_number ?? '' }} · {{ $booking->boardingPoint?->stop_name ?? 'Tour origin' }} to {{ $booking->droppingPoint?->stop_name ?? 'Tour destination' }}</p>
    <p>Booking source: {{ \Illuminate\Support\Str::headline($booking->booking_source) }} · Agent: {{ $booking->agent?->full_name ?? '—' }} · Booking city: {{ $booking->bookingCity?->name ?? '—' }}</p>
    <div class="booking-summary-grid mb-4">
        <div class="booking-summary-item"><span class="summary-dot summary-blue"></span><span class="summary-copy"><strong>{{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}</strong><small>Total payable</small></span></div>
        <div class="booking-summary-item"><span class="summary-dot summary-green"></span><span class="summary-copy"><strong>{{ $booking->currency }} {{ number_format($booking->amountPaid(), 2) }}</strong><small>Amount paid</small></span></div>
        <div class="booking-summary-item"><span class="summary-dot {{ $booking->amountRemaining() > 0 ? 'summary-amber' : 'summary-green' }}"></span><span class="summary-copy"><strong>{{ $booking->currency }} {{ number_format($booking->amountRemaining(), 2) }}</strong><small>Remaining amount</small></span></div>
    </div>
    <p>Status: {{ \Illuminate\Support\Str::headline($booking->booking_status) }} · Payment: {{ \Illuminate\Support\Str::headline($booking->payment_status) }} · Due at booking: {{ $booking->currency }} {{ number_format((float) $booking->amount_due_at_booking, 2) }}</p>
    @if($booking->booking_source === 'agent' && $booking->booking_status === 'awaiting_admin_confirmation')<p class="text-warning fw-semibold">The agent paid the {{ $booking->currency }} {{ number_format((float) $booking->amount_due_at_booking, 2) }} advance through the selected gateway. Verify the payment record before confirming this booking.</p>@endif
    @if($booking->agentCommission)
        <p>Commission snapshot: {{ $booking->agentCommission->commission_type }} {{ $booking->agentCommission->commission_rate_snapshot }} · {{ $booking->currency }} {{ number_format((float) $booking->agentCommission->commission_amount, 2) }} · {{ \Illuminate\Support\Str::headline($booking->agentCommission->commission_status) }}</p>
    @endif
</section>

<section class="admin-detail-card mb-4">
    <h2>Passengers</h2>
    <div class="table-responsive"><table class="admin-table"><thead><tr><th>Seat</th><th>Passenger</th><th>Age</th><th>Gender</th><th>Fare</th></tr></thead><tbody>
        @forelse($booking->passengers as $passenger)
            <tr><td>{{ $passenger->seat_number_snapshot }}</td><td>{{ $passenger->passenger_name }}</td><td>{{ $passenger->age }}</td><td>{{ \Illuminate\Support\Str::headline($passenger->gender) }}</td><td>{{ $booking->currency }} {{ number_format((float) $passenger->seat_price, 2) }}</td></tr>
        @empty
            <tr><td colspan="5">No passenger details recorded.</td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="admin-detail-card mb-4">
    <h2>Payments</h2>
    <div class="table-responsive"><table class="admin-table"><thead><tr><th>Payment reference</th><th>Method</th><th>Transaction reference</th><th>Status</th><th>Amount</th><th>Received</th></tr></thead><tbody>
        @forelse($booking->payments as $payment)
            <tr><td>{{ $payment->payment_reference }}</td><td>{{ $payment->paymentGateway?->name ?? \Illuminate\Support\Str::headline($payment->payment_method) }}</td><td>{{ $payment->transaction_id ?? '—' }}</td><td>{{ \Illuminate\Support\Str::headline($payment->payment_status) }}</td><td>{{ $payment->currency ?? $booking->currency }} {{ number_format((float) $payment->amount, 2) }}</td><td>{{ $payment->paid_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="6">No payment records.</td></tr>
        @endforelse
    </tbody></table></div>

    @if($booking->booking_status === 'confirmed' && $booking->amountRemaining() > 0)
        <form class="admin-filter-bar mt-4" method="POST" action="{{ route('admin.bookings.action', $booking) }}">
            @csrf
            <input type="hidden" name="action" value="confirm_remaining">
            <label>Payment method<select name="payment_method" required><option value="cash">Cash</option><option value="upi">UPI</option><option value="bank_transfer">Bank transfer</option><option value="other">Other offline payment</option></select></label>
            <label>Transaction/reference number<input name="transaction_id" maxlength="255" value="{{ old('transaction_id') }}" placeholder="Optional"></label>
            <button class="admin-button" type="submit">Confirm remaining amount received · {{ $booking->currency }} {{ number_format($booking->amountRemaining(), 2) }}</button>
        </form>
        <p class="panel-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Use this action only after receiving the full displayed outstanding balance.</p>
    @elseif($booking->booking_status === 'confirmed' && $booking->amountRemaining() <= 0)
        <p class="text-success fw-semibold mt-3">Booking fully paid.</p>
    @endif
</section>

@foreach($booking->cancellations as $cancel)
    <section class="admin-detail-card mb-3"><h2>Cancellation request · {{ \Illuminate\Support\Str::headline($cancel->cancellation_status) }}</h2><p>{{ $cancel->reason }}</p><p>Refund amount: {{ $booking->currency }} {{ number_format((float) $cancel->refund_amount, 2) }}</p></section>
@endforeach

<div class="d-flex flex-wrap gap-2">
    @if($booking->booking_source === 'agent' && $booking->booking_status === 'awaiting_admin_confirmation')
        <form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="confirm_agent_deposit"><button class="admin-button" type="submit">Confirm agent advance payment · {{ $booking->currency }} {{ number_format((float) $booking->amount_due_at_booking, 2) }}</button></form>
        <p class="panel-note w-100"><i class="bi bi-info-circle" aria-hidden="true"></i> Verify the payment transaction before confirming the booking.</p>
    @endif
    @if($booking->booking_status === 'awaiting_payment')
        @if($booking->booking_source !== 'agent')<form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="record_cash"><button class="admin-button" type="submit">Record {{ $booking->currency }} {{ number_format((float) $booking->amount_due_at_booking, 2) }} advance and confirm</button></form>@endif
    @endif
    @if($booking->booking_status === 'cancellation_requested')
        <form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="approve_cancellation"><label>Admin notes<input name="admin_notes"></label><button class="admin-button" type="submit">Approve cancellation and release seats</button></form>
        <form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="deny_cancellation"><button class="admin-button admin-button-secondary" type="submit">Deny request</button></form>
    @endif
    @if($booking->booking_status === 'cancelled' && $booking->payment_status === 'refund_pending')
        <form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="confirm_refund"><button class="admin-button" type="submit">Confirm refund processed</button><small>Use only after the refund is completed with the provider or offline.</small></form>
    @endif
    @if($booking->booking_status === 'confirmed')
        <form method="POST" action="{{ route('admin.bookings.action', $booking) }}">@csrf<input type="hidden" name="action" value="complete"><button class="admin-button admin-button-secondary" type="submit">Mark completed</button></form>
    @endif
</div>
@endsection
