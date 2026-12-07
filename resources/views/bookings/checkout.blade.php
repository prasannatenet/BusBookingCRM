@extends('layouts.public')

@section('title', 'Checkout · '.$tour->tour_name)

@section('content')
    @php
        $boardingStops = $tour->stops->where('pickup_enabled', true);
        $droppingStops = $tour->stops->where('drop_enabled', true);
        $selectedBaseFare = $seatFares->sum();
        $pricingRulesBySeat = $seats->mapWithKeys(function ($seat) use ($tour, $tourPricingRules, $seatFares) {
            $matching = $tourPricingRules->filter(fn ($rule) =>
                ($rule->seat_number === null || strcasecmp($rule->seat_number, $seat->seat_number) === 0)
                && ($rule->seat_type === null || $rule->seat_type === $seat->seat_type)
                && ($rule->pricing_category === null || $rule->pricing_category === $seat->pricing_category)
            );
            $specific = $matching->filter(fn ($rule) => $rule->boarding_stop_id !== null || $rule->dropping_stop_id !== null)
                ->sortByDesc(fn ($rule) => (int) ($rule->boarding_stop_id !== null) + (int) ($rule->dropping_stop_id !== null))
                ->first();
            $general = $matching->first(fn ($rule) => $rule->boarding_stop_id === null && $rule->dropping_stop_id === null);

            return [$seat->id => ['base' => $seatFares[$seat->id], 'tour' => (float) ($specific?->price ?? $general?->price ?? $tour->base_price), 'rule' => $specific ?? $general]];
        });
        $total = $pricingRulesBySeat->sum(fn ($fare) => $fare['tour'] + $fare['base']);
    @endphp

    <section class="checkout-page">
        <a class="checkout-back" href="{{ route('bookings.seats', $tour) }}"><i class="bi bi-arrow-left"></i> Back to seat selection</a>

        <header class="checkout-heading">
            <div>
                <span class="checkout-kicker">COMPLETE YOUR BOOKING</span>
                <h1>Passenger details</h1>
                <p>Enter your contact information and the details for each passenger.</p>
            </div>
            <div class="checkout-step"><span>Step 2 of 3</span><div><i></i></div></div>
        </header>

        <div class="checkout-hold-timer" role="status" data-expires-at="{{ $seatHoldExpiresAt->toIso8601String() }}" data-seat-selection-url="{{ route('bookings.seats', $tour) }}">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <span>Your seats are held for <strong id="seat-hold-countdown">10:00</strong></span>
        </div>

        @if ($errors->any())
            <div class="checkout-error" role="alert"><i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('bookings.store', $tour) }}" class="checkout-layout">
            @csrf
            <div class="checkout-main">
                <section class="checkout-card">
                    <div class="checkout-section-title"><span class="checkout-icon"><i class="bi bi-person-lines-fill"></i></span><div><h2>Contact information</h2><p>We’ll send your booking updates here.</p></div></div>
                    <div class="checkout-fields">
                        <label class="checkout-field"><span>Full name <b>*</b></span><input name="customer_name" autocomplete="name" placeholder="Your full name" required value="{{ old('customer_name', auth()->user()?->name) }}"></label>
                        <label class="checkout-field"><span>Email address <b>*</b></span><input type="email" name="customer_email" autocomplete="email" placeholder="you@example.com" required value="{{ old('customer_email', auth()->user()?->email) }}"></label>
                        <label class="checkout-field"><span>Mobile number <b>*</b></span><input name="customer_phone" autocomplete="tel" inputmode="tel" placeholder="+91 00000 00000" required value="{{ old('customer_phone') }}"></label>
                        <label class="checkout-field"><span>Alternate mobile <small>Optional</small></span><input name="alternate_phone" inputmode="tel" placeholder="Alternate contact number" value="{{ old('alternate_phone') }}"></label>
                        @if ($boardingStops->isNotEmpty())
                            <label class="checkout-field"><span>Boarding point <b>*</b></span><select name="boarding_point_id" required><option value="">Choose your boarding point</option>@foreach ($boardingStops as $stop)<option value="{{ $stop->id }}" @selected(old('boarding_point_id') == $stop->id)>{{ $stop->stop_name }}{{ $stop->address ? ' · '.$stop->address : '' }}</option>@endforeach</select></label>
                        @endif
                        @if ($droppingStops->isNotEmpty())
                            <label class="checkout-field"><span>Dropping point <b>*</b></span><select name="dropping_point_id" required><option value="">Choose your dropping point</option>@foreach ($droppingStops as $stop)<option value="{{ $stop->id }}" @selected(old('dropping_point_id') == $stop->id)>{{ $stop->stop_name }}{{ $stop->address ? ' · '.$stop->address : '' }}</option>@endforeach</select></label>
                        @endif
                    </div>
                </section>

                <section class="checkout-card">
                    <div class="checkout-section-title"><span class="checkout-icon"><i class="bi bi-people-fill"></i></span><div><h2>Passenger details</h2><p>Please enter the details for each selected seat.</p></div></div>
                    @foreach ($seats as $i => $seat)
                        <fieldset class="checkout-passenger">
                            <legend><span class="passenger-seat">{{ $seat->seat_number }}</span><span>Passenger {{ $loop->iteration }}</span><strong>₹{{ number_format($pricingRulesBySeat[$seat->id]['tour'] + $pricingRulesBySeat[$seat->id]['base'], 2) }}</strong></legend>
                            <input type="hidden" name="passengers[{{ $i }}][seat_id]" value="{{ $seat->id }}">
                            <div class="checkout-fields passenger-fields">
                                <label class="checkout-field"><span>Passenger name <b>*</b></span><input name="passengers[{{ $i }}][passenger_name]" autocomplete="off" placeholder="Name as on ID" required value="{{ old("passengers.$i.passenger_name") }}"></label>
                                <label class="checkout-field"><span>Age <b>*</b></span><input type="number" min="1" max="120" name="passengers[{{ $i }}][age]" placeholder="Age" required value="{{ old("passengers.$i.age") }}"></label>
                                <label class="checkout-field"><span>Gender <b>*</b></span><select name="passengers[{{ $i }}][gender]" required><option value="">Select gender</option><option value="female" @selected(old("passengers.$i.gender") === 'female')>Female</option><option value="male" @selected(old("passengers.$i.gender") === 'male')>Male</option><option value="other" @selected(old("passengers.$i.gender") === 'other')>Other</option></select></label>
                                <label class="checkout-field"><span>Contact number <small>Optional</small></span><input name="passengers[{{ $i }}][contact_number]" inputmode="tel" placeholder="Passenger contact" value="{{ old("passengers.$i.contact_number") }}"></label>
                            </div>
                        </fieldset>
                    @endforeach
                </section>
            </div>

            <aside class="checkout-sidebar">
                <section class="checkout-card journey-card">
                    <span class="checkout-kicker">YOUR JOURNEY</span>
                    <h2>{{ $tour->tour_name }}</h2>
                    <div class="journey-route"><strong>{{ $tour->source ?: 'Starting point' }}</strong><span><i class="bi bi-arrow-down"></i></span><strong>{{ $tour->destination ?: 'Destination' }}</strong></div>
                    <div class="journey-meta"><span><i class="bi bi-calendar3"></i>{{ $tour->departure_date->format('D, d M Y') }}</span><span><i class="bi bi-clock"></i>{{ substr((string) $tour->departure_time, 0, 5) }}</span></div>
                    <div class="checkout-divider"></div>
                    <div class="checkout-selected-seats"><span>Selected seats</span><div>@foreach ($seats as $seat)<b>{{ $seat->seat_number }}</b>@endforeach</div></div>
                    <div class="checkout-divider"></div>
                    <div class="checkout-price-heading">JOURNEY ROUTE</div>
                    @php($forwardRoute = collect([$tour->source ?: 'Starting point', ...$tour->stops->pluck('stop_name')->all(), $tour->destination ?: 'Destination'])->filter()->values())
                    <div class="journey-route-sequence" aria-label="Forward journey route">
                        @foreach ($forwardRoute as $routePoint)
                            <span>{{ $routePoint }}</span>@if (!$loop->last)<i class="bi bi-arrow-right" aria-hidden="true"></i>@endif
                        @endforeach
                    </div>
                    {{-- <p class="journey-return-note">The return trip takes you from your selected drop-off point back to your boarding point.</p> --}}
                    {{-- <div class="journey-route-sequence journey-route-reverse" aria-label="Return route from selected drop-off point to boarding point">
                        @foreach ($forwardRoute->reverse()->values() as $routePoint)
                            <span>{{ $routePoint }}</span>@if (!$loop->last)<i class="bi bi-arrow-left" aria-hidden="true"></i>@endif
                        @endforeach
                    </div> --}}
                    {{-- <p class="checkout-fare-hint">Tour route prices apply after you choose boarding and dropping points. Your total updates to the matching price.</p> --}}
                    <div class="checkout-price-heading">SELECTED SEAT FARES</div>
                    @foreach ($seats as $seat)
                        <div class="checkout-fare-item"><div><strong>Seat {{ $seat->seat_number }}</strong><small>Bus seat fare</small></div><span>₹{{ number_format($pricingRulesBySeat[$seat->id]['base'], 2) }}</span></div>
                        <div class="checkout-fare-item fare-adjustment"><div><strong>Tour fare</strong><small>{{ $pricingRulesBySeat[$seat->id]['rule']?->boardingStop?->stop_name ?? 'Tour base price' }}{{ $pricingRulesBySeat[$seat->id]['rule']?->droppingStop?->stop_name ? ' → '.$pricingRulesBySeat[$seat->id]['rule']->droppingStop->stop_name : '' }}</small></div><span>₹{{ number_format($pricingRulesBySeat[$seat->id]['tour'], 2) }}</span></div>
                    @endforeach
                    <div class="checkout-price-row"><span>Bus seat fares</span><strong>₹{{ number_format($selectedBaseFare, 2) }}</strong></div>
                    <div class="checkout-price-row checkout-total"><span>Total journey fare</span><strong id="checkout-total" data-base-fare="{{ $baseTourFare }}">₹{{ number_format($baseTourFare, 2) }}</strong></div>
                    <div class="checkout-deposit"><span>Due now · {{ number_format($depositPercentage, 2) }}% online payment</span><strong id="checkout-deposit" data-percentage="{{ $depositPercentage }}">₹{{ number_format($depositAmount, 2) }}</strong></div>
                    <div class="checkout-balance"><span>Remaining at the boading point</span><strong id="checkout-balance">₹{{ number_format(max(0, $baseTourFare - $depositAmount), 2) }}</strong></div>
                    <div class="checkout-payment-note"><i class="bi bi-credit-card-2-front"></i><span><strong>Online deposit required</strong><small>Pay this percentage of the full tour fare to book.</small></span></div>
                    <button class="checkout-submit" type="submit">Continue to payment <i class="bi bi-arrow-right"></i></button>
                    <p class="checkout-secure"><i class="bi bi-shield-check"></i> Your details are handled securely.</p>
                </section>
            </aside>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const holdTimer = document.querySelector('.checkout-hold-timer');
            const countdown = document.getElementById('seat-hold-countdown');
            const submitButton = document.querySelector('.checkout-layout button[type="submit"]');
            const holdDeadline = Date.parse(holdTimer.dataset.expiresAt);
            let timeoutRedirectStarted = false;
            const updateHoldCountdown = () => {
                const remaining = Math.max(0, Math.ceil((holdDeadline - Date.now()) / 1000));
                const minutes = Math.floor(remaining / 60).toString().padStart(2, '0');
                const seconds = (remaining % 60).toString().padStart(2, '0');
                countdown.textContent = `${minutes}:${seconds}`;

                if (remaining === 0 && !timeoutRedirectStarted) {
                    timeoutRedirectStarted = true;
                    holdTimer.classList.add('is-expired');
                    holdTimer.querySelector('span').textContent = 'Time out. Your seat hold expired. Returning to seat selection…';
                    submitButton.disabled = true;
                    window.setTimeout(() => {
                        window.location.assign(`${holdTimer.dataset.seatSelectionUrl}?timeout=1`);
                    }, 1200);
                }
            };
            updateHoldCountdown();
            window.setInterval(updateHoldCountdown, 1000);

            const boarding = document.querySelector('[name="boarding_point_id"]');
            const dropping = document.querySelector('[name="dropping_point_id"]');
            const total = document.getElementById('checkout-total');
            const deposit = document.getElementById('checkout-deposit');
            const balance = document.getElementById('checkout-balance');
            const percentage = Number(deposit.dataset.percentage || 0);
            const fares = @json($routeFareMatrix->mapWithKeys(fn ($route) => [$route['boarding']->id.'-'.$route['dropping']->id => $route['fare']]));
            const updateTotal = () => {
                let fare = Number(total.dataset.baseFare);
                if (boarding?.value && dropping?.value) {
                    const routeFare = fares[`${boarding.value}-${dropping.value}`];
                    if (routeFare !== undefined) fare = Number(routeFare);
                }
                const dueNow = Math.round(fare * percentage) / 100;
                total.textContent = `₹${fare.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                deposit.textContent = `₹${dueNow.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                balance.textContent = `₹${Math.max(0, fare - dueNow).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            };
            boarding?.addEventListener('change', updateTotal);
            dropping?.addEventListener('change', updateTotal);
        })();
    </script>
@endpush
