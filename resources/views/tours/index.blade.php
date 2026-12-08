@extends('layouts.public')

@section('title', 'Explore tours')

@section('content')
    <section class="public-hero">
        <div class="public-hero-copy"><span class="public-eyebrow">TRAVEL COMFORTABLY · ARRIVE READY</span>
            <h1>Your next journey<br><span>starts here.</span></h1>
            <p>Find your route, choose your travel date, and book your seat with confidence. Explore upcoming trips and transparent fares.</p>
            <a class="public-hero-cta" href="#find-your-journey">Find your trip <i class="bi bi-arrow-down-right" aria-hidden="true"></i></a>
            <div class="public-hero-points"><span><i class="bi bi-check-circle-fill"></i> Simple booking</span><span><i class="bi bi-check-circle-fill"></i> Clear seat availability</span><span><i class="bi bi-check-circle-fill"></i> Secure payments</span></div>
        </div>
        <div class="public-hero-art" aria-hidden="true"><span class="hero-sun"></span><span class="hero-road"></span><i class="bi bi-bus-front-fill"></i><span class="hero-route-pin pin-one"><i class="bi bi-geo-alt-fill"></i></span><span class="hero-route-pin pin-two"><i class="bi bi-geo-alt-fill"></i></span></div>
    </section>

    <section class="public-tour-section" id="find-your-journey" aria-labelledby="upcoming-tours-heading">
        <form class="tour-search-panel" method="get" action="{{ route('tours.index') }}" role="search" aria-label="Filter tours">
            <div class="tour-search-heading">
                <div><span class="public-eyebrow">FIND YOUR JOURNEY</span><h2>Search and filter</h2></div>
                @if (request()->query())<a class="tour-clear-filters" href="{{ route('tours.index') }}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Clear filters</a>@endif
            </div>
            <div class="tour-search-fields">
                <label class="tour-search-field"><span>From</span><input name="from" placeholder="Departure city" value="{{ request('from') }}"></label>
                <label class="tour-search-field"><span>To</span><input name="to" placeholder="Destination city" value="{{ request('to') }}"></label>
                <label class="tour-search-field"><span>Travel date</span><input type="date" name="date" value="{{ request('date') }}"></label>
                <label class="tour-search-field"><span>Bus type</span><select name="bus_type"><option value="">Any bus type</option>@foreach ($busTypes as $type)<option value="{{ $type }}" @selected(request('bus_type') === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>@endforeach</select></label>
                <label class="tour-search-field"><span>Maximum fare</span><span class="tour-price-input"><span aria-hidden="true">₹</span><input type="number" name="max_price" min="0" step="any" placeholder="No limit" value="{{ request('max_price') }}"></span></label>
                <label class="tour-available-filter"><input type="checkbox" name="available" value="1" @checked(request()->boolean('available'))><span>Only show tours with available seats</span></label>
                <button class="tour-search-button" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Search tours</button>
            </div>
        </form>

        <div class="public-section-heading">
            <div>
                <span class="public-eyebrow">PUBLISHED JOURNEYS</span>
                <h2 id="upcoming-tours-heading">Upcoming tours</h2>
            </div>
            <span class="public-tour-count">{{ $tours->total() }} {{ \Illuminate\Support\Str::plural('tour', $tours->total()) }}</span>
        </div>

        <div class="public-tour-grid">
            @forelse ($tours as $tour)
                <article class="public-tour-card">
                    @if ($tour->main_image)
                        <a class="public-tour-card-image" href="{{ route('tours.show', $tour) }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tour->main_image) }}" alt="{{ $tour->tour_name }}" loading="lazy">
                        </a>
                    @else
                        <div class="public-tour-card-image public-tour-card-image-placeholder" aria-hidden="true"><i class="bi bi-bus-front"></i><span>{{ $tour->source ?: 'Your next journey' }} <i class="bi bi-arrow-right"></i> {{ $tour->destination ?: 'Explore with us' }}</span></div>
                    @endif
                    <div class="public-tour-card-content">
                        <div class="public-tour-card-heading">
                            <div>
                                <span class="public-tour-category">{{ \Illuminate\Support\Str::headline($tour->category) }}</span>
                                <h3><a href="{{ route('tours.show', $tour) }}">{{ $tour->tour_name }}</a></h3>
                            </div>
                            <div class="public-tour-fare">
                                <small>Base fare</small>
                                <strong>₹{{ number_format((float) $tour->base_price, 2) }}</strong>
                            </div>
                        </div>

                        @if ($tour->description)
                            <p class="public-tour-description">{{ $tour->description }}</p>
                        @endif

                        <div class="public-route-line">
                            <strong>{{ $tour->source ?: 'Departure point to be announced' }}</strong>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            <strong>{{ $tour->destination ?: 'Destination to be announced' }}</strong>
                        </div>

                        <div class="public-tour-facts">
                            <div><small>Departure</small><strong>{{ $tour->departure_date->format('d M Y') }} · {{ substr((string) $tour->departure_time, 0, 5) }}</strong></div>
                            <div><small>Arrival</small><strong>{{ $tour->arrival_date->format('d M Y') }} · {{ substr((string) $tour->arrival_time, 0, 5) }}</strong></div>
                            <div><small>Seats available</small><strong>{{ $tour->available_seats_count }}</strong></div>
                        </div>

                        @if ($tour->amenities->isNotEmpty())
                            <div class="public-tour-amenities">
                                <h4>Tour amenities</h4>
                                <x-amenity-display :amenities="$tour->amenities" :limit="3" />
                            </div>
                        @endif

                        <div class="public-tour-actions">
                            <a class="public-tour-action public-tour-action-primary" href="{{ route('tours.show', $tour) }}">
                                <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                                Book this tour
                            </a>
                            <a class="public-tour-action public-tour-action-secondary" href="{{ route('tours.show', $tour) }}">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                                View details
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="public-empty-state">
                    <i class="bi bi-map" aria-hidden="true"></i>
                    <h3>No upcoming tours are available yet</h3>
                    <p>Please check back later for newly published journeys.</p>
                </div>
            @endforelse
        </div>

        @if ($tours->hasPages())
            <div class="public-pagination">{{ $tours->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
