@extends('layouts.public')

@section('title', 'Choose seats · '.$tour->tour_name)

@section('content')
    <section class="customer-seats-page">
        <a class="checkout-back" href="{{ route('tours.show', $tour) }}"><i class="bi bi-arrow-left"></i> {{ $tour->tour_name }}</a>
        <header class="customer-seats-heading">
            <div><span class="checkout-kicker">SELECT YOUR SEATS</span><h1>Choose seats</h1><p>{{ $tour->source ?: 'Starting point' }} → {{ $tour->destination ?: 'Destination' }} · {{ $tour->departure_date->format('D, d M Y') }} · {{ substr((string) $tour->departure_time, 0, 5) }}</p></div>
            <div class="seat-availability-count"><strong>{{ $tour->seatInventories->where('availability_status', 'available')->count() }}</strong><span>seats available</span></div>
        </header>

        @if (request()->boolean('timeout'))<div class="checkout-error" role="alert"><i class="bi bi-hourglass-bottom"></i> Time out: your 10-minute seat hold expired. Please select your seats again.</div>@endif

        @if ($errors->any())<div class="checkout-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('bookings.lock', $tour) }}" id="seat-form">
            @csrf
            <div class="customer-seat-legend"><span><i class="legend-seat legend-available"></i>Available</span><span><i class="legend-seat legend-selected"></i>Selected</span><span><i class="legend-seat legend-busy"></i>Booked / unavailable</span></div>

            @if ($layoutDecks->isNotEmpty())
                <section class="customer-layout-card">
                    <header class="customer-layout-card-heading"><div><span class="checkout-kicker">BUS FLOOR PLAN</span><h2>Select seats by deck</h2></div><span>{{ $layoutDecks->count() }} {{ \Illuminate\Support\Str::plural('deck', $layoutDecks->count()) }}</span></header>
                    <div class="customer-layout-decks {{ $layoutDecks->count() > 1 ? 'has-multiple-decks' : '' }}">
                    @foreach ($layoutDecks as $deck)
                        @php
                            $inventoryByNumber = $tour->seatInventories->where('deck_number', $deck['deck_number'])->keyBy(fn ($inventory) => mb_strtolower(trim($inventory->seat_number)));
                            $items = collect($deck['items']);
                            $exits = $items->where('type', 'emergency_exit');
                            $frontExits = $exits->where('side', 'front');
                            $rearExits = $exits->where('side', 'rear');
                            $leftExits = $exits->filter(fn ($exit) => ($exit['side'] ?? 'left') === 'left');
                            $rightExits = $exits->where('side', 'right');
                            $frontToilet = $items->first(fn ($item) => $item['type'] === 'toilet' && ($item['side'] ?? null) === 'front');
                            $gridItems = $items->filter(fn ($item) => ! in_array($item['type'], ['driver', 'emergency_exit'], true) && ! ($item['type'] === 'toilet' && ($item['side'] ?? null) === 'front'));
                        @endphp
                        <section class="customer-deck-card">
                            <div class="customer-deck-heading"><div><span class="checkout-kicker">{{ $deck['deck_number'] === 1 ? 'LOWER DECK' : 'UPPER DECK' }}</span><h2>{{ $deck['deck_number'] === 1 ? 'Lower deck' : 'Upper deck' }}</h2></div><span>{{ ucfirst($tour->bus->seatLayouts->firstWhere('deck_number', $deck['deck_number'])?->layout_data['mode'] ?? 'seater') }} layout</span></div>
                            <div class="customer-floor-scroll">
                                <div class="bus-floor-plan bus-deck-card bus-floor-plan-saved customer-bus-floor">
                                    <div class="bus-front-cap"><span class="bus-deck-title">FRONT</span><div class="bus-driver-bay">
                                        @if ($items->firstWhere('type', 'driver'))<span class="bus-driver-marker bus-driver-static" title="Driver"><svg viewBox="0 0 28 28" class="bus-steering-svg" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="14" cy="14" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.2 12.2h7.1M16.7 12.2h7.1M14 16.8v7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></span>@elseif($deck['deck_number'] === 1)<span class="bus-driver-placeholder" title="Driver bay"><svg viewBox="0 0 28 28" class="bus-steering-svg" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="14" cy="14" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.2 12.2h7.1M16.7 12.2h7.1M14 16.8v7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></span>@endif
                                    </div></div>
                                    @if ($frontToilet)<div class="bus-cabin-row"><div class="bus-toilet-bay"><span class="bus-toilet-marker bus-toilet-static"><i class="bi bi-badge-wc"></i><span>{{ $frontToilet['label'] ?: 'Toilet' }}</span></span></div></div>@endif
                                    <div class="bus-plan-body">
                                        <div class="bus-front-exits">@foreach ($frontExits as $exit)<span class="bus-exit-marker bus-exit-marker-static bus-exit-front" style="--edge-position: {{ $exit['side_position'] ?? $exit['y'] ?? 50 }}%"><span class="bus-exit-bar"></span><span class="bus-exit-label">{{ $exit['label'] ?: 'Exit' }}</span></span>@endforeach</div>
                                        <div class="bus-window-rail bus-window-rail-left">@foreach ($leftExits as $exit)<span class="bus-exit-marker bus-exit-marker-static bus-exit-left" style="--edge-position: {{ $exit['side_position'] ?? $exit['x'] ?? 50 }}%"><span class="bus-exit-bar"></span></span>@endforeach</div>
                                        <div class="bus-preview-grid customer-seat-grid" style="--editor-rows: {{ $deck['rows'] }}; --editor-columns: {{ $deck['columns'] }}">
                                            @foreach ($gridItems as $item)
                                                @php
                                                    $type = $item['type'];
                                                    $seatNumber = trim((string) ($item['seat_number'] ?? ''));
                                                    $inventory = $seatNumber !== '' ? $inventoryByNumber->get(mb_strtolower($seatNumber)) : null;
                                                    $seatType = in_array($type, ['regular_seat', 'semi_sleeper', 'ladies_seat', 'sleeper_berth'], true);
                                                    $blocked = $type === 'blocked_seat' || ($item['status'] ?? 'available') === 'blocked' || ($inventory && $inventory->availability_status !== 'available');
                                                    $selected = $inventory && $inventory->availability_status === 'available';
                                                    $price = $inventory ? (float) ($inventory->price ?? $tour->base_price) : (float) ($item['price'] ?? $tour->base_price);
                                                    $rotation = (int) ($item['rotation'] ?? 0);
                                                    $tileClasses = collect(['bus-preview-tile', 'item-'.$type, $blocked ? 'is-blocked' : null, ($type === 'ladies_seat' || ($item['gender_restriction'] ?? 'any') === 'women') ? 'is-women' : null, $type === 'semi_sleeper' ? 'is-semi-sleeper' : null, $inventory ? 'customer-inventory-seat' : null, $inventory && $inventory->availability_status === 'temporarily_blocked' ? 'customer-temporarily-locked' : null, $inventory && in_array($inventory->availability_status, ['admin_blocked', 'reserved'], true) ? 'customer-admin-blocked' : null])->filter()->implode(' ');
                                                @endphp
                                                @if ($inventory && $seatType && ! $blocked)
                                                    <label class="{{ $tileClasses }} customer-seat-tile" style="grid-row:{{ $item['row'] }};grid-column:{{ $item['column'] }}" title="Seat {{ $seatNumber }} · ₹{{ number_format($price, 2) }}">
                                                        <input type="checkbox" name="seat_ids[]" value="{{ $inventory->id }}" data-price="{{ $price }}" aria-label="Seat {{ $seatNumber }} · ₹{{ number_format($price, 2) }}">
                                                        @include('bookings.partials.seat-shape', ['type' => $type, 'item' => $item, 'seatNumber' => $seatNumber, 'price' => $price, 'blocked' => false, 'rotation' => $rotation])
                                                    </label>
                                                @elseif ($inventory && $seatType)
                                                    <span class="{{ $tileClasses }} customer-seat-tile customer-seat-unavailable" style="grid-row:{{ $item['row'] }};grid-column:{{ $item['column'] }}" title="Seat {{ $seatNumber }} · {{ str_replace('_', ' ', $inventory->availability_status) }}">
                                                        @include('bookings.partials.seat-shape', ['type' => $type, 'item' => $item, 'seatNumber' => $seatNumber, 'price' => $price, 'blocked' => true, 'rotation' => $rotation])
                                                    </span>
                                                @else
                                                    <span class="{{ $tileClasses }}" style="grid-row:{{ $item['row'] }};grid-column:{{ $item['column'] }}" title="{{ $item['label'] ?? config('buses.seat_types.'.$type, ucfirst(str_replace('_', ' ', $type))) }}">
                                                        @include('bookings.partials.seat-shape', ['type' => $type, 'item' => $item, 'seatNumber' => $seatNumber, 'price' => $price, 'blocked' => $blocked, 'rotation' => $rotation])
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                        <div class="bus-window-rail bus-window-rail-right">@foreach ($rightExits as $exit)<span class="bus-exit-marker bus-exit-marker-static bus-exit-right" style="--edge-position: {{ $exit['side_position'] ?? $exit['x'] ?? 50 }}%"><span class="bus-exit-bar"></span></span>@endforeach</div>
                                    </div>
                                    <div class="bus-rear-cap"><span class="bus-cap-label">REAR</span><div class="bus-rear-exits">@foreach ($rearExits as $exit)<span class="bus-exit-marker bus-exit-marker-static bus-exit-rear" style="--edge-position: {{ $exit['side_position'] ?? $exit['y'] ?? 50 }}%"><span class="bus-exit-bar"></span></span>@endforeach</div></div>
                                </div>
                            </div>
                        </section>
                    @endforeach
                    </div>
                </section>
            @else
                <div class="customer-seat-fallback"><h2>Choose from available seats</h2><div class="seat-grid">@foreach ($tour->seatInventories as $seat)<label class="seat-choice {{ $seat->availability_status !== 'available' ? 'unavailable' : '' }}"><input type="checkbox" name="seat_ids[]" value="{{ $seat->id }}" data-price="{{ $seat->price ?? $tour->base_price }}" @disabled($seat->availability_status !== 'available')><span>{{ $seat->seat_number }}</span><small>₹{{ number_format((float) ($seat->price ?? $tour->base_price), 2) }}</small></label>@endforeach</div></div>
            @endif

            <div class="customer-seat-summary"><span id="seat-summary" aria-live="polite">Select up to 6 seats to continue</span><button class="checkout-submit" id="continue-seats" type="submit" disabled>Continue to passenger details <i class="bi bi-arrow-right"></i></button></div>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('seat-form');
            const summary = document.getElementById('seat-summary');
            const continueButton = document.getElementById('continue-seats');
            const inputs = [...form.querySelectorAll('input[name="seat_ids[]"]:not(:disabled)')];
            const refreshSelection = () => {
                const selected = inputs.filter(input => input.checked);
                continueButton.disabled = selected.length === 0 || selected.length > 6;
                if (selected.length === 0) {
                    summary.textContent = 'Select up to 6 seats to continue';
                    return;
                }
                const total = selected.reduce((sum, seat) => sum + Number(seat.dataset.price), 0);
                summary.textContent = `${selected.length} seat(s) selected · ₹${total.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
            };

            inputs.forEach(input => input.addEventListener('change', () => {
                const selected = inputs.filter(seat => seat.checked);
                if (selected.length > 6) {
                    input.checked = false;
                    summary.textContent = 'You can select up to 6 seats per booking.';
                }
                refreshSelection();
            }));

            form.addEventListener('submit', event => {
                refreshSelection();
                if (continueButton.disabled) event.preventDefault();
            });

            // Browsers can restore checkbox state on Back/Forward navigation. Require
            // a fresh selection so every continuation creates a fresh server-side hold.
            window.addEventListener('pageshow', () => {
                inputs.forEach(input => { input.checked = false; });
                refreshSelection();
            });
            refreshSelection();
        })();
    </script>
@endpush
