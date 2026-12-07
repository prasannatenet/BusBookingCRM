@extends('layouts.public')

@section('title', 'Ticket '.$booking->booking_reference)

@push('styles')
    <style>
        .ticket-card{max-width:820px;margin:24px auto;background:#fff;border:1px solid #dbe2ea;border-radius:18px;overflow:hidden;box-shadow:0 18px 48px rgba(15,35,60,.09)}
        .ticket-head{padding:28px 32px;background:#14233b;color:#fff;display:flex;justify-content:space-between;gap:20px;align-items:center}
        .ticket-head h1{font-size:26px;margin:4px 0}.ticket-head p{margin:0;color:#d9e3ef}.ticket-ref{font-size:13px;text-align:right}.ticket-body{padding:28px 32px}.ticket-route{display:grid;grid-template-columns:1fr auto 1fr;gap:18px;align-items:center;padding:20px;border-radius:12px;background:#f3f6f9}.ticket-route div:last-child{text-align:right}.ticket-route small,.ticket-facts small{display:block;color:#64748b;font-size:12px;text-transform:uppercase;letter-spacing:.05em}.ticket-route strong{font-size:20px}.ticket-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 28px;margin:26px 0}.ticket-passengers{width:100%;border-collapse:collapse}.ticket-passengers th,.ticket-passengers td{padding:12px;border-bottom:1px solid #e5eaf0;text-align:left}.ticket-passengers th{font-size:12px;color:#64748b;text-transform:uppercase}.ticket-foot{padding:16px 32px;background:#f8fafc;color:#526176;font-size:13px}.ticket-actions{max-width:820px;margin:0 auto 28px;display:flex;gap:10px;justify-content:flex-end}.ticket-print{border:0;border-radius:8px;background:#b38a32;color:white;padding:10px 18px;font-weight:600}
        @media print{body{background:white!important}.public-header,.public-footer,.ticket-actions{display:none!important}.public-main{padding:0!important;max-width:none!important}.ticket-card{margin:0 auto;box-shadow:none;border:1px solid #9aa6b2;max-width:none}.ticket-head,.ticket-foot,.ticket-route{-webkit-print-color-adjust:exact;print-color-adjust:exact}.ticket-card{break-inside:avoid}}
        @media(max-width:600px){.ticket-head,.ticket-body{padding:22px}.ticket-head{align-items:flex-start;flex-direction:column}.ticket-ref{text-align:left}.ticket-route{grid-template-columns:1fr}.ticket-route div:last-child{text-align:left}.ticket-facts{grid-template-columns:1fr}}
    </style>
@endpush

@section('content')
    <article class="ticket-card">
        <header class="ticket-head"><div><span>BUS BOOKING · TRAVEL TICKET</span><h1>{{ $booking->tour->tour_name }}</h1><p>{{ $booking->tour->departure_date->format('l, d M Y') }} · {{ substr((string) $booking->tour->departure_time, 0, 5) }}</p></div><div class="ticket-ref"><span>BOOKING REFERENCE</span><br><strong>{{ $booking->booking_reference }}</strong></div></header>
        <div class="ticket-body">
            <div class="ticket-route"><div><small>From</small><strong>{{ $booking->tour->source }}</strong><div>{{ $booking->boardingPoint?->stop_name }}</div></div><i class="bi bi-arrow-right fs-4" aria-hidden="true"></i><div><small>To</small><strong>{{ $booking->tour->destination }}</strong><div>{{ $booking->droppingPoint?->stop_name }}</div></div></div>
            <div class="ticket-facts"><div><small>Passenger contact</small><strong>{{ $booking->customer_name }}</strong><div>{{ $booking->customer_email }} · {{ $booking->customer_phone }}</div></div><div><small>Bus</small><strong>{{ $booking->tour->bus?->bus_name ?? 'Bus details pending' }}</strong><div>{{ $booking->tour->bus?->registration_number }}</div></div><div><small>Arrival</small><strong>{{ $booking->tour->arrival_date->format('d M Y') }} · {{ substr((string) $booking->tour->arrival_time, 0, 5) }}</strong></div><div><small>Payment</small><strong>{{ \Illuminate\Support\Str::headline($booking->payment_status) }} · {{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}</strong></div></div>
            <h2 class="h5">Passengers and seats</h2><div class="table-responsive"><table class="ticket-passengers"><thead><tr><th>Passenger</th><th>Seat</th><th>Age</th></tr></thead><tbody>@foreach ($booking->passengers as $passenger)<tr><td>{{ $passenger->passenger_name }}</td><td>{{ $passenger->seat_number_snapshot }}</td><td>{{ $passenger->age }}</td></tr>@endforeach</tbody></table></div>
        </div>
        <footer class="ticket-foot">Please arrive at the boarding point 30 minutes before departure. Keep this ticket and a valid photo ID available during boarding.</footer>
    </article>
    <div class="ticket-actions"><button id="print-ticket" class="ticket-print" type="button"><i class="bi bi-printer me-1" aria-hidden="true"></i> Print / Save as PDF</button></div>
@endsection

@push('scripts')
    <script>document.getElementById('print-ticket')?.addEventListener('click', () => window.print());</script>
@endpush
