@extends('admin.layouts.app')

@section('title', $bus->bus_name)
@section('page-title', 'Bus Details')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">FLEET OPERATIONS / BUS DETAILS</span>
            <h2>{{ $bus->bus_name }}</h2>
            <p>{{ $bus->registration_number }} · {{ $bus->operator_name }}</p>
        </div>
        <div class="module-heading-actions">
            <a class="btn btn-light module-secondary-button" href="{{ route('admin.buses.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> All buses</a>
            <a class="btn btn-light module-secondary-button" href="{{ route('admin.buses.edit', $bus) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
            <a class="btn btn-primary module-primary-button" href="{{ route('admin.buses.seat-layouts.edit', $bus) }}"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Manage layout</a>
        </div>
    </div>

    <div class="bus-detail-grid">
        <section class="module-panel bus-detail-main">
            <div class="bus-detail-cover">
                @if ($bus->main_image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($bus->main_image) }}" alt="{{ $bus->bus_name }}">
                @else
                    <span><i class="bi bi-bus-front" aria-hidden="true"></i></span>
                @endif
                <span class="bus-status-badge status-{{ $bus->status }}"><span></span>{{ config('buses.statuses.'.$bus->status) }}</span>
            </div>
            <div class="bus-detail-content">
                <div class="bus-detail-title-row">
                    <div><h3>{{ $bus->bus_name }}</h3><span>{{ $bus->registration_number }}</span></div>
                    <span class="bus-type-chip">{{ config('buses.types.'.$bus->bus_type) }}</span>
                </div>
                <dl class="bus-detail-facts">
                    <div><dt>Operator</dt><dd>{{ $bus->operator_name }}</dd></div>
                    <div><dt>Model</dt><dd>{{ $bus->bus_model ?: 'Not specified' }}</dd></div>
                    <div><dt>Manufacturer</dt><dd>{{ $bus->manufacturer ?: 'Not specified' }}</dd></div>
                    <div><dt>Manufacturing year</dt><dd>{{ $bus->manufacturing_year ?: 'Not specified' }}</dd></div>
                    <div><dt>Fuel type</dt><dd>{{ $bus->fuel_type ? config('buses.fuel_types.'.$bus->fuel_type) : 'Not specified' }}</dd></div>
                    <div><dt>Decks</dt><dd>{{ $bus->total_decks }}</dd></div>
                </dl>
                @if ($bus->description)
                    <div class="bus-description"><h4>Description</h4><p>{{ $bus->description }}</p></div>
                @endif
                <div class="bus-category-list">
                    @foreach ($bus->categories as $category)
                        <span>{{ config('buses.categories.'.$category, $category) }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="module-panel bus-capacity-card">
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-blue"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span>
                <div><h3>Passenger capacity</h3><p>Derived from the physical layout</p></div>
            </div>
            <div class="bus-capacity-numbers">
                <div><strong>{{ $bus->total_seats }}</strong><span>Seats</span></div>
                <div><strong>{{ $bus->total_berths }}</strong><span>Sleeper berths</span></div>
            </div>
            <p class="capacity-help">Capacity is recalculated when you save the permanent layout. Tour-specific availability is managed separately.</p>
            <a class="btn btn-primary module-primary-button w-100" href="{{ route('admin.buses.seat-layouts.edit', $bus) }}">Open seat layout builder</a>
        </section>

        @if ($bus->images->isNotEmpty())
            <section class="module-panel bus-detail-gallery">
                <div class="bus-form-section-heading">
                    <span class="form-section-icon form-icon-violet"><i class="bi bi-images" aria-hidden="true"></i></span>
                    <div><h3>Bus gallery</h3><p>{{ $bus->images->count() }} additional {{ \Illuminate\Support\Str::plural('image', $bus->images->count()) }}</p></div>
                </div>
                <div class="bus-gallery-grid">
                    @foreach ($bus->images as $image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="{{ $bus->bus_name }} gallery photo" loading="lazy">
                    @endforeach
                </div>
            </section>
        @endif

        <section class="module-panel bus-detail-specs">
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-orange"><i class="bi bi-sliders" aria-hidden="true"></i></span>
                <div><h3>Specifications & amenities</h3><p>Capacity, comfort and safety features</p></div>
            </div>
            <dl class="bus-detail-facts">
                <div><dt>Total seats</dt><dd>{{ $bus->total_seats }}</dd></div>
                <div><dt>Total sleeper berths</dt><dd>{{ $bus->total_berths }}</dd></div>
                <div><dt>Layout dimensions</dt><dd>{{ $bus->number_of_rows }} rows × {{ $bus->number_of_columns }} columns</dd></div>
                <div><dt>Created</dt><dd>{{ $bus->created_at->format('M j, Y · g:i A') }}</dd></div>
                <div><dt>Last updated</dt><dd>{{ $bus->updated_at->format('M j, Y · g:i A') }}</dd></div>
            </dl>
            @if ($bus->amenities->isNotEmpty())
                <x-amenity-display :amenities="$bus->amenities" :limit="6" />
            @endif
        </section>

        <section class="module-panel bus-detail-staff">
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-green"><i class="bi bi-people" aria-hidden="true"></i></span>
                <div><h3>Assigned staff</h3><p>Staff accounts linked to this vehicle</p></div>
            </div>
            <div class="bus-staff-list">
                @foreach ([
                    ['label' => 'Primary driver', 'user' => $bus->primaryDriver],
                    ['label' => 'Secondary driver', 'user' => $bus->secondaryDriver],
                    ['label' => 'Conductor', 'user' => $bus->conductor],
                ] as $assignment)
                    <div class="bus-staff-row">
                        <span class="staff-avatar"><i class="bi bi-person" aria-hidden="true"></i></span>
                        <span><strong>{{ $assignment['user']?->name ?? 'Unassigned' }}</strong><small>{{ $assignment['label'] }}{{ $assignment['user'] ? ' · '.$assignment['user']->email : '' }}</small></span>
                    </div>
                @endforeach
            </div>
            <a class="bus-edit-link" href="{{ route('admin.buses.edit', $bus) }}">Edit staff assignments <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </section>

        <section class="module-panel bus-detail-layout">
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-cyan"><i class="bi bi-grid" aria-hidden="true"></i></span>
                <div><h3>Permanent seat layouts</h3><p>Physical arrangement by deck</p></div>
            </div>
            @forelse ($bus->seatLayouts as $layout)
                @php
                    $layoutItems = $layout->items();
                    $layoutExits = collect($layoutItems)->where('type', 'emergency_exit');
                    $leftExits = $layoutExits->filter(static fn (array $exit): bool => ($exit['side'] ?? 'left') === 'left');
                    $rightExits = $layoutExits->filter(static fn (array $exit): bool => ($exit['side'] ?? 'left') === 'right');
                    $frontExits = $layoutExits->filter(static fn (array $exit): bool => ($exit['side'] ?? 'left') === 'front');
                    $rearExits = $layoutExits->filter(static fn (array $exit): bool => ($exit['side'] ?? 'left') === 'rear');
                @endphp
                <div class="saved-layout-card">
                    <div class="saved-layout-card-heading">
                        <span><strong>{{ $layout->layout_name }}</strong><small>Deck {{ $layout->deck_number }} · {{ ucfirst($layout->layout_data['mode']) }} · {{ count($layout->items()) }} items</small></span>
                        <span class="layout-item-count">{{ collect($layout->items())->whereIn('type', ['regular_seat', 'semi_sleeper', 'ladies_seat'])->count() }} seats · {{ collect($layout->items())->where('type', 'sleeper_berth')->count() }} berths</span>
                    </div>
                    @php
                        $frontToilet = collect($layoutItems)->first(static fn (array $item): bool => $item['type'] === 'toilet' && ($item['side'] ?? null) === 'front');
                        $gridItems = collect($layoutItems)->filter(static fn (array $item): bool => ! in_array($item['type'], ['driver', 'emergency_exit'], true) && ! ($item['type'] === 'toilet' && ($item['side'] ?? null) === 'front'));
                    @endphp
                    <div class="bus-floor-plan-scroll">
                    <div class="bus-floor-plan bus-deck-card bus-floor-plan-saved">
                        <div class="bus-front-cap">
                            <span class="bus-deck-title">{{ $layout->layout_name ?: ($layout->deck_number === 1 ? 'Lower deck' : 'Upper deck') }}</span>
                            <div class="bus-driver-bay">
                                @if ($driverPosition = collect($layoutItems)->firstWhere('type', 'driver'))
                                    <span class="bus-driver-marker bus-driver-static" title="Driver"><svg viewBox="0 0 28 28" class="bus-steering-svg" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="14" cy="14" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.2 12.2h7.1M16.7 12.2h7.1M14 16.8v7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></span>
                                @elseif ($layout->deck_number === 1)
                                    <span class="bus-driver-placeholder" title="Driver bay"><svg viewBox="0 0 28 28" class="bus-steering-svg" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="14" cy="14" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.2 12.2h7.1M16.7 12.2h7.1M14 16.8v7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></span>
                                @endif
                            </div>
                        </div>
                        @if ($frontToilet)
                            <div class="bus-cabin-row">
                                <div class="bus-toilet-bay">
                                    <span class="bus-toilet-marker bus-toilet-static" title="{{ $frontToilet['label'] ?: 'Toilet' }}">
                                        <i class="bi bi-badge-wc" aria-hidden="true"></i>
                                        <span>{{ $frontToilet['label'] ?: 'Toilet' }}</span>
                                    </span>
                                </div>
                            </div>
                        @endif
                        <div class="bus-plan-body">
                            <div class="bus-front-exits">
                                @foreach ($frontExits as $exit)
                                    <span class="bus-exit-marker bus-exit-marker-static bus-exit-front" style="--edge-position: {{ $exit['side_position'] ?? $exit['y'] ?? 50 }}%" title="{{ $exit['label'] ?: 'Emergency exit' }}"><span class="bus-exit-bar"></span><span class="bus-exit-label">{{ $exit['label'] ?: 'Emergency Exit' }}</span></span>
                                @endforeach
                            </div>
                            <div class="bus-window-rail bus-window-rail-left">
                                @foreach ($leftExits as $exit)
                                    <span class="bus-exit-marker bus-exit-marker-static bus-exit-left" style="--edge-position: {{ $exit['side_position'] ?? $exit['x'] ?? 50 }}%" title="{{ $exit['label'] ?: 'Emergency window exit' }}"><span class="bus-exit-bar"></span><span class="bus-exit-label">{{ $exit['label'] ?: 'Emergency Exit' }}</span></span>
                                @endforeach
                            </div>
                            <div class="bus-preview-grid" style="--editor-rows: {{ $layout->layout_data['rows'] }}; --editor-columns: {{ $layout->layout_data['columns'] }}">
                                @foreach ($gridItems as $item)
                                    @php
                                        $itemType = $item['type'];
                                        $rotation = (int) ($item['rotation'] ?? 0);
                                        $isBlocked = $itemType === 'blocked_seat' || ($item['status'] ?? 'available') === 'blocked';
                                        $isWomen = $itemType === 'ladies_seat' || ($item['gender_restriction'] ?? 'any') === 'women';
                                        $isSemi = $itemType === 'semi_sleeper';
                                        $isSleeper = $itemType === 'sleeper_berth';
                                        $isSeat = in_array($itemType, ['regular_seat', 'semi_sleeper', 'ladies_seat', 'blocked_seat'], true);
                                        $seatCode = trim((string) ($item['seat_number'] ?? ''));
                                        $rawPrice = $item['price'] ?? null;
                                        $priceText = ($rawPrice !== null && $rawPrice !== '') ? (fmod((float) $rawPrice, 1.0) === 0.0 ? (string) (int) $rawPrice : number_format((float) $rawPrice, 2, '.', '')) : '';
                                        $tileClasses = collect([
                                            'bus-preview-tile',
                                            'item-'.$itemType,
                                            $isBlocked ? 'is-blocked' : null,
                                            ($isWomen && ! $isBlocked) ? 'is-women' : null,
                                            ($isSemi && ! $isBlocked) ? 'is-semi-sleeper' : null,
                                        ])->filter()->implode(' ');
                                    @endphp
                                    <span class="{{ $tileClasses }}" style="grid-row: {{ $item['row'] }}; grid-column: {{ $item['column'] }};" title="{{ $seatCode ?: ($item['label'] ?: config('buses.seat_types.'.$itemType)) }}">
                                        @if ($isSleeper)
                                            @php
                                                $isHorizontal = in_array($rotation, [90, 270], true);
                                                $berthClass = 'bus-berth-shape'.($isHorizontal ? ' is-horizontal' : '').($rotation === 180 ? ' pillow-top' : '').($rotation === 90 ? ' pillow-right' : '').($rotation === 270 ? ' pillow-left' : '');
                                            @endphp
                                            <span class="{{ $berthClass }}">
                                                @if ($isBlocked)
                                                    @if ($seatCode !== '')
                                                        <span class="bus-berth-code">{{ $seatCode }}</span>
                                                    @endif
                                                    <svg viewBox="0 0 20 20" class="bus-blocked-svg" aria-hidden="true"><circle cx="10" cy="6.2" r="2.2" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M6.2 14.2a3.8 3.8 0 0 1 7.6 0" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/><path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                                                @else
                                                    @if ($priceText !== '' && $seatCode !== '')
                                                        <span class="bus-berth-code">{{ $seatCode }}</span>
                                                    @endif
                                                    <span class="bus-berth-pillow"></span>
                                                @endif
                                            </span>
                                            <span class="bus-tile-caption">{{ $isBlocked ? 'Blocked' : ($priceText !== '' ? '₹'.$priceText : ($seatCode ?: 'Berth')) }}</span>
                                        @elseif ($isSeat)
                                            <span class="bus-seat-shape">
                                                <span class="bus-seat-svg-wrap" style="transform: rotate({{ $rotation }}deg)">
                                                    @if ($isBlocked)
                                                        <svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><rect x="4.5" y="2.5" width="23" height="19.5" rx="4" class="seat-cushion-blocked"/><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame-blocked"/><circle cx="16" cy="9.5" r="2.1" class="seat-blocked-mark"/><path d="M12.2 16.5a3.8 3.8 0 0 1 7.6 0M11 7l10 10M21 7L11 17" class="seat-blocked-cross"/></svg>
                                                    @else
                                                        <svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame"/><rect x="5.5" y="2.2" width="21" height="19.2" rx="3.5" class="seat-cushion"/><rect x="7" y="22.2" width="18" height="3.8" rx="1.8" class="seat-backrest"/></svg>
                                                    @endif
                                                </span>
                                                @if (($priceText !== '' || $isBlocked) && $seatCode !== '')
                                                    <span class="bus-seat-code">{{ $seatCode }}</span>
                                                @endif
                                            </span>
                                            <span class="bus-tile-caption">{{ $isBlocked ? 'Blocked' : ($priceText !== '' ? '₹'.$priceText : ($seatCode ?: 'Seat')) }}</span>
                                        @elseif (! in_array($itemType, ['aisle', 'space'], true))
                                            @php
                                                $facilityIcon = match ($itemType) {
                                                    'conductor' => 'bi-person-badge',
                                                    'stair' => 'bi-bar-chart-steps',
                                                    'toilet' => 'bi-badge-wc',
                                                    'pantry' => 'bi-cup-hot',
                                                    default => 'bi-grid-3x3',
                                                };
                                            @endphp
                                            <span class="bus-facility-badge" style="transform: rotate({{ $rotation }}deg)">
                                                <i class="bi {{ $facilityIcon }}" aria-hidden="true"></i>
                                                <span>{{ $item['label'] ?: mb_substr(config('buses.seat_types.'.$itemType), 0, 5) }}</span>
                                            </span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                            <div class="bus-window-rail bus-window-rail-right">
                                @foreach ($rightExits as $exit)
                                    <span class="bus-exit-marker bus-exit-marker-static bus-exit-right" style="--edge-position: {{ $exit['side_position'] ?? $exit['x'] ?? 50 }}%" title="{{ $exit['label'] ?: 'Emergency window exit' }}"><span class="bus-exit-bar"></span><span class="bus-exit-label">{{ $exit['label'] ?: 'Emergency Exit' }}</span></span>
                                @endforeach
                            </div>
                        </div>
                        <div class="bus-rear-cap">
                            <span class="bus-cap-label">REAR</span>
                            <div class="bus-rear-exits">
                                @foreach ($rearExits as $exit)
                                    <span class="bus-exit-marker bus-exit-marker-static bus-exit-rear" style="--edge-position: {{ $exit['side_position'] ?? $exit['y'] ?? 50 }}%" title="{{ $exit['label'] ?: 'Emergency rear door' }}"><span class="bus-exit-bar"></span><span class="bus-exit-label">{{ $exit['label'] ?: 'Emergency Exit' }}</span></span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            @empty
                <div class="bus-layout-empty">
                    <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                    <strong>No seat layout saved</strong>
                    <span>Create the bus's permanent physical floor plan.</span>
                </div>
            @endforelse
            <a class="btn btn-light module-secondary-button mt-3" href="{{ route('admin.buses.seat-layouts.edit', $bus) }}">Manage seat layout</a>
        </section>
    </div>
@endsection
