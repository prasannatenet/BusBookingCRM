@extends('layouts.public')
@section('title', 'Pay booking '.$booking->booking_reference)
@section('content')
<section class="booking-page"><span class="public-eyebrow">SECURE PAYMENT</span><h1>{{ $booking->booking_status === 'confirmed' ? 'Pay remaining balance' : 'Pay booking deposit' }}</h1><p>{{ $booking->tour->tour_name }} · Booking {{ $booking->booking_reference }}</p><div class="ticket-total">Total {{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }} · Paid {{ $booking->currency }} {{ number_format($booking->amountPaid(), 2) }} · Pay now {{ $booking->currency }} {{ number_format($booking->booking_status === 'confirmed' ? $booking->amountRemaining() : (float) $booking->amount_due_at_booking, 2) }}</div>
@if (session('success'))<div class="booking-success">{{ session('success') }}</div>@endif @if ($errors->any())<div class="booking-alert">{{ $errors->first() }}</div>@endif
@forelse ($gateways as $gateway)<form method="post" action="{{ route('payments.initiate', ['booking' => $booking->booking_reference, 'key' => $accessKey]) }}" class="gateway-pay-form">@csrf<input type="hidden" name="gateway_id" value="{{ $gateway->id }}"><button type="submit" class="public-button">Pay securely with {{ $gateway->name }} @if ($gateway->is_default) · Recommended @endif</button><small>Supports {{ implode(', ', $gateway->supported_payment_methods ?? []) }} · {{ implode(', ', $gateway->supported_currencies ?? []) }}</small></form>@empty<p>No online payment providers are currently available for {{ $booking->currency }}. Please contact support.</p>@endforelse
<a class="public-button public-button-muted" href="{{ route('bookings.show', ['booking' => $booking->booking_reference, 'key' => $accessKey]) }}">Return to booking</a></section>
@endsection
@push('scripts')
@if ($gateways->contains(fn ($gateway) => $gateway->driver === 'razorpay'))<script src="https://checkout.razorpay.com/v1/checkout.js"></script>@endif
@if ($gateways->contains(fn ($gateway) => $gateway->driver === 'cashfree'))<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>@endif
<script>
document.querySelectorAll('.gateway-pay-form').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('button'); button.disabled = true;
    try {
        const response = await fetch(form.action, {method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:new FormData(form)});
        const order = await response.json(); if (!response.ok) throw new Error(order.message || 'Could not start payment.');
        if (order.checkout_type === 'redirect') { if (!order.checkout_url) throw new Error('The provider did not return a checkout URL.'); window.location.assign(order.checkout_url); return; }
        if (order.checkout_type === 'post_redirect') {
            const checkoutForm = document.createElement('form'); checkoutForm.method = 'POST'; checkoutForm.action = order.checkout_url;
            Object.entries(order.checkout_fields || {}).forEach(([key, value]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = key; input.value = value; checkoutForm.append(input); });
            document.body.append(checkoutForm); checkoutForm.submit(); return;
        }
        if (order.checkout_type === 'cashfree') {
            const cashfree = Cashfree({mode: order.cashfree_mode});
            const result = await cashfree.checkout({paymentSessionId: order.payment_session_id, redirectTarget: '_self'});
            if (result?.error) throw new Error(result.error.message || 'Cashfree checkout could not be opened.');
            return;
        }
        const checkout = new Razorpay({...order, handler: async (result) => {
            const verified = await fetch(order.callback_url, {method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(result)});
            if (!verified.ok) throw new Error('The payment could not be verified. Contact support if your account was charged.');
            window.location.assign(order.return_url);
        }, modal:{ondismiss:() => {button.disabled=false;}}});
        checkout.on('payment.failed', () => {button.disabled=false; alert('The payment did not complete. You can retry or choose another method.');}); checkout.open();
    } catch (error) {button.disabled=false; alert(error.message);}
}));
</script>
@endpush
