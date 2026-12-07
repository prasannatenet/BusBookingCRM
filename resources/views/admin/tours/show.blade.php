@extends('admin.layouts.app')
@section('title', $tour->tour_name)
@section('page-title', 'Tour Details')
@section('content')
    <div class="module-page-heading">
        <div class="tour-detail-heading-copy">
            <span class="module-eyebrow">{{ $tour->tour_code }}</span>
            <h2>{{ $tour->tour_name }}</h2>
            <p>{{ $categories[$tour->category] ?? $tour->category }} · {{ $journeyTypes[$tour->journey_type] ?? $tour->journey_type }}</p>
        </div>
        <div class="tour-detail-actions">
            <a class="btn btn-light" href="{{ route('admin.tours.edit', $tour) }}"><i class="bi bi-pencil"></i> Edit</a>
            <form method="POST" action="{{ route('admin.tours.duplicate', $tour) }}">@csrf<button class="btn btn-light" type="submit"><i class="bi bi-copy"></i> Duplicate</button></form>
            <a class="btn btn-primary" href="{{ route('admin.tours.seats', $tour) }}"><i class="bi bi-grid-3x3-gap"></i> Manage seats</a>
            @if (! in_array($tour->status, ['cancelled', 'completed'], true))
                <form method="POST" action="{{ route('admin.tours.status', $tour) }}">@csrf<input type="hidden" name="status" value="cancelled"><button class="btn btn-outline-danger" type="submit" onclick="return confirm('Cancel this tour?')"><i class="bi bi-x-circle"></i> Cancel</button></form>
            @endif
        </div>
    </div>
    @if ($tour->main_image || $tour->images->isNotEmpty())
        <section class="module-panel tour-image-panel">
            @if ($tour->main_image)
                <img class="tour-primary-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tour->main_image) }}" alt="{{ $tour->tour_name }} primary image">
            @endif
            @if ($tour->images->isNotEmpty())
                <div class="tour-image-gallery" aria-label="Secondary tour images">
                    @foreach ($tour->images as $image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="{{ $tour->tour_name }} secondary image {{ $loop->iteration }}" loading="lazy">
                    @endforeach
                </div>
            @endif
        </section>
    @endif
    <div class="tour-detail-grid">
        <section class="module-panel tour-detail-panel">
            <h3>Tour overview</h3>
            <dl class="tour-detail-list">
                <dt>Status</dt><dd><span class="bus-status-badge status-{{ $tour->status }}"><span></span>{{ $statuses[$tour->status] ?? $tour->status }}</span></dd>
                <dt>Journey date</dt><dd>{{ $tour->journey_date->format('d M Y') }}</dd>
                <dt>Departure</dt><dd>{{ $tour->departure_date->format('d M Y') }} · {{ substr($tour->departure_time, 0, 5) }}</dd>
                <dt>Arrival</dt><dd>{{ $tour->arrival_date->format('d M Y') }} · {{ substr($tour->arrival_time, 0, 5) }}</dd>
            </dl>
        </section>
        <section class="module-panel tour-detail-panel">
            <h3>Bus information</h3>
            <dl class="tour-detail-list">
                <dt>Bus</dt><dd>{{ $tour->bus->bus_name }}</dd>
                <dt>Registration</dt><dd>{{ $tour->bus->registration_number }}</dd>
                <dt>Type</dt><dd>{{ config('buses.types.'.$tour->bus->bus_type, $tour->bus->bus_type) }}</dd>
                <dt>Capacity</dt><dd>{{ $tour->total_seats }} seats · {{ $tour->total_berths }} berths</dd>
            </dl>
        </section>
        <section class="module-panel tour-detail-panel">
            <h3>Staff</h3>
            <dl class="tour-detail-list">
                <dt>Primary driver</dt><dd>{{ $tour->primaryDriver?->name ?: 'Not assigned' }}</dd>
                <dt>Secondary driver</dt><dd>{{ $tour->secondaryDriver?->name ?: 'Not assigned' }}</dd>
                <dt>Conductor</dt><dd>{{ $tour->conductor?->name ?: 'Not assigned' }}</dd>
            </dl>
        </section>
        <section class="module-panel tour-detail-panel">
            <h3>Route</h3>
            <dl class="tour-detail-list">
                <dt>Source</dt><dd>{{ $tour->source ?: '—' }}</dd>
                <dt>Destination</dt><dd>{{ $tour->destination ?: '—' }}</dd>
                <dt>Distance</dt><dd>{{ $tour->distance_km ? number_format((float) $tour->distance_km, 2).' km' : '—' }}</dd>
            </dl>
        </section>
    </div>

    @php
        $available = $tour->seatInventories->where('availability_status', 'available')->count();
        $booked = $tour->seatInventories->where('availability_status', 'booked')->count();
        $blocked = $tour->seatInventories->whereIn('availability_status', ['temporarily_blocked', 'admin_blocked'])->count();
        $reserved = $tour->seatInventories->where('availability_status', 'reserved')->count();
    @endphp
    <section class="module-panel tour-detail-panel tour-detail-section">
        <h3>Seat statistics</h3>
        <div class="tour-stat-grid">
            <div><strong>{{ $tour->seatInventories->count() }}</strong><span>Total</span></div><div><strong>{{ $available }}</strong><span>Available</span></div><div><strong>{{ $booked }}</strong><span>Booked</span></div><div><strong>{{ $blocked }}</strong><span>Blocked</span></div><div><strong>{{ $reserved }}</strong><span>Reserved</span></div>
        </div>
    </section>
    <section class="module-panel tour-detail-panel tour-detail-section">
        <h3>Stops</h3>
        @forelse ($tour->stops as $stop)<div class="tour-stop-summary"><strong>{{ $stop->stop_sequence }}. {{ $stop->stop_name }}</strong><span>{{ $stop->address ?: '—' }}</span><small>{{ $stop->expected_arrival_at?->format('d M, H:i') ?: 'Arrival time not set' }} · {{ $stop->pickup_enabled ? 'Pickup' : 'No pickup' }} · {{ $stop->drop_enabled ? 'Drop' : 'No drop' }}</small></div>@empty<p class="text-muted mb-0">No tour-specific stops configured.</p>@endforelse
    </section>
    @if ($tour->amenities->isNotEmpty())
        <section class="module-panel tour-detail-panel tour-detail-section">
            <h3>Tour amenities</h3>
            <x-amenity-display :amenities="$tour->amenities" :limit="6" />
        </section>
    @endif
    @if ($tour->bus->amenities->isNotEmpty())
        <section class="module-panel tour-detail-panel tour-detail-section">
            <h3>Assigned bus amenities</h3>
            <x-amenity-display :amenities="$tour->bus->amenities" :limit="6" />
        </section>
    @endif
    <section class="module-panel tour-detail-panel tour-detail-section">
        <h3>Fare per person</h3>
        <div class="table-responsive">
            <table class="table tour-fare-table align-middle">
                <thead>
                    <tr><th>Fare type</th><th>Base price</th><th>Seat/Sleeper price</th><th>Total per person</th></tr>
                </thead>
                <tbody>
                    @forelse ($seatFares as $fare)
                        <tr>
                            <td><strong>{{ $fare['type'] }}</strong></td>
                            <td>₹{{ number_format((float) $tour->base_price, 2) }}</td>
                            <td>₹{{ number_format($fare['seat_price'], 2) }}</td>
                            <td class="tour-fare-total">₹{{ number_format($fare['total_fare'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><p class="mb-0 text-muted">Seat fares will appear when seat inventory is generated.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
