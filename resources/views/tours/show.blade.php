@extends('layouts.public')

@section('title', $tour->tour_name)

@section('content')
    <div class="tour-detail-page">
        <a class="public-back-link tour-detail-back" href="{{ route('tours.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> All upcoming tours</a>

        <section class="tour-detail-hero" aria-labelledby="tour-title">
            @if ($tour->main_image)
                <img class="tour-detail-hero-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tour->main_image) }}" alt="" fetchpriority="high">
            @else
                <div class="tour-detail-hero-placeholder" aria-hidden="true"><i class="bi bi-bus-front"></i><span>Your next journey starts here</span></div>
            @endif
            <div class="tour-detail-hero-shade" aria-hidden="true"></div>
            <div class="tour-detail-hero-content">
                <span class="tour-detail-category"><i class="bi bi-compass" aria-hidden="true"></i> {{ \Illuminate\Support\Str::headline($tour->category) }}</span>
                <h1 id="tour-title">{{ $tour->tour_name }}</h1>
                <p><strong>{{ $tour->source ?: 'Departure point to be announced' }}</strong><i class="bi bi-arrow-right" aria-hidden="true"></i><strong>{{ $tour->destination ?: 'Destination to be announced' }}</strong></p>
            </div>
            <span class="tour-detail-seat-badge"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ $tour->available_seats_count }} seats available</span>
        </section>

        <div class="tour-detail-layout">
            <div class="tour-detail-main">
                <section class="tour-detail-overview" aria-label="Tour schedule">
                    <div class="tour-overview-item"><span class="tour-overview-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span><span><small>Departure</small><strong>{{ $tour->departure_date->format('D, d M Y') }}</strong><em>{{ substr((string) $tour->departure_time, 0, 5) }}</em></span></div>
                    <div class="tour-overview-item"><span class="tour-overview-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span><span><small>Arrival</small><strong>{{ $tour->arrival_date->format('D, d M Y') }}</strong><em>{{ substr((string) $tour->arrival_time, 0, 5) }}</em></span></div>
                    <div class="tour-overview-item"><span class="tour-overview-icon"><i class="bi bi-signpost-2" aria-hidden="true"></i></span><span><small>Journey type</small><strong>{{ \Illuminate\Support\Str::headline($tour->journey_type) }}</strong></span></div>
                </section>

                @if ($tour->description)
                    <section class="tour-detail-card tour-description-card">
                        <span class="public-eyebrow">ABOUT THIS JOURNEY</span>
                        <h2>Travel with {{ config('app.name') }}</h2>
                        <p>{{ $tour->description }}</p>
                    </section>
                @endif

                @if ($tour->amenities->isNotEmpty())
                    <section class="tour-detail-card">
                        <div class="tour-detail-section-heading"><span class="tour-detail-section-icon"><i class="bi bi-stars" aria-hidden="true"></i></span><div><h2>Tour amenities</h2><p>Included with this journey</p></div></div>
                        <x-amenity-display :amenities="$tour->amenities" :limit="8" />
                    </section>
                @endif

                @if ($tour->bus->amenities->isNotEmpty())
                    <section class="tour-detail-card">
                        <div class="tour-detail-section-heading"><span class="tour-detail-section-icon"><i class="bi bi-bus-front" aria-hidden="true"></i></span><div><h2>Bus amenities</h2><p>Comforts available onboard</p></div></div>
                        <x-amenity-display :amenities="$tour->bus->amenities" :limit="8" />
                    </section>
                @endif

                @if ($tour->stops->isNotEmpty())
                    <section class="tour-detail-card">
                        <div class="tour-detail-section-heading"><span class="tour-detail-section-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></span><div><h2>Stops along the way</h2><p>Planned points on your route</p></div></div>
                        <ol class="tour-detail-stops">
                            @foreach ($tour->stops as $stop)
                                <li><span class="tour-stop-marker" aria-hidden="true"></span><div><strong>{{ $stop->stop_name }}</strong>@if ($stop->address)<span>{{ $stop->address }}</span>@endif @if ($stop->expected_arrival_at)<small><i class="bi bi-clock" aria-hidden="true"></i> Expected arrival {{ $stop->expected_arrival_at->format('d M, H:i') }}</small>@endif</div></li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($tour->images->isNotEmpty())
                    <section class="tour-detail-card">
                        <div class="tour-detail-section-heading"><span class="tour-detail-section-icon"><i class="bi bi-images" aria-hidden="true"></i></span><div><h2>More tour photos</h2><p>A look at the places and experience</p></div></div>
                        <div class="tour-detail-gallery">
                            @foreach ($tour->images as $image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="{{ $tour->tour_name }} photo {{ $loop->iteration }}" loading="lazy">
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="tour-detail-sidebar" aria-label="Booking summary">
                <section class="tour-booking-card">
                    <span class="tour-booking-card-kicker">YOUR TRIP</span>
                    <div class="tour-booking-fare"><small>Starting from</small><strong>₹{{ number_format((float) $tour->base_price, 2) }}</strong><span>per seat</span></div>
                    <div class="tour-booking-divider"></div>
                    <div class="tour-booking-summary-row"><span><i class="bi bi-calendar3" aria-hidden="true"></i> Departure</span><strong>{{ $tour->departure_date->format('d M Y') }}</strong></div>
                    <div class="tour-booking-summary-row"><span><i class="bi bi-clock" aria-hidden="true"></i> Departure time</span><strong>{{ substr((string) $tour->departure_time, 0, 5) }}</strong></div>
                    <div class="tour-booking-summary-row"><span><i class="bi bi-person-check" aria-hidden="true"></i> Seats left</span><strong>{{ $tour->available_seats_count }}</strong></div>
                    <div class="tour-booking-deposit"><i class="bi bi-shield-check" aria-hidden="true"></i><span><strong>{{ number_format((float) $tour->online_payment_percentage, 0) }}% deposit to reserve</strong><small>Choose seats to see your trip total.</small></span></div>
                    @if ($tour->available_seats_count > 0)
                        <a class="tour-detail-book-button" href="{{ route('bookings.seats', $tour) }}">Choose your seats <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    @else
                        <span class="tour-detail-sold-out">No seats currently available</span>
                    @endif
                    <p class="tour-booking-secure"><i class="bi bi-lock-fill" aria-hidden="true"></i> Secure booking · No login needed</p>
                </section>
            </aside>
        </div>
    </div>
@endsection
