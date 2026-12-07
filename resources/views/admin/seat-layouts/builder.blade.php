@extends('admin.layouts.app')

@section('title', 'Seat Layout · '.$bus->bus_name)
@section('page-title', 'Seat Layout Builder')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">FLEET OPERATIONS / SEAT LAYOUT</span>
            <h2>{{ $bus->bus_name }} <span class="bus-name-registration">{{ $bus->registration_number }}</span></h2>
            <p>Build and save the permanent physical interior of this bus.</p>
        </div>
        <div class="module-heading-actions">
            <a class="btn btn-light module-secondary-button" href="{{ route('admin.buses.show', $bus) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Bus details</a>
            <button class="btn btn-light module-secondary-button" type="button" data-layout-preview><i class="bi bi-eye" aria-hidden="true"></i> Preview</button>
        </div>
    </div>

    <div class="layout-principle-note"><i class="bi bi-shield-check" aria-hidden="true"></i><span>This is the bus's <strong>permanent physical layout</strong>. Booking availability is kept separately for each scheduled tour.</span></div>

    <div class="layout-editor-grid">
        <section class="module-panel layout-builder-panel">
            <form method="POST" action="{{ route('admin.buses.seat-layouts.update', $bus) }}" data-layout-form data-total-decks="{{ $bus->total_decks }}" data-bus-type="{{ $bus->bus_type }}" data-rows="{{ $bus->number_of_rows }}" data-columns="{{ $bus->number_of_columns }}" data-layout-state="{{ json_encode($layoutStates, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="layouts_payload" data-layout-payload>

                @if ($bus->total_decks > 1)
                    <div class="layout-deck-tabs" role="tablist" aria-label="Bus decks">
                        @for ($deck = 1; $deck <= $bus->total_decks; $deck++)
                            <button type="button" class="layout-deck-tab {{ $deck === 1 ? 'active' : '' }}" data-deck-tab="{{ $deck }}" role="tab" aria-selected="{{ $deck === 1 ? 'true' : 'false' }}">
                                <i class="bi bi-layers" aria-hidden="true"></i> {{ $deck === 1 ? 'Lower deck' : 'Upper deck' }}
                            </button>
                        @endfor
                    </div>
                @endif

                <div class="layout-editor-toolbar">
                    <div class="layout-name-field">
                        <label for="layoutName">Layout name</label>
                        <input class="form-control" id="layoutName" type="text" maxlength="80" data-layout-name>
                    </div>
                    <label class="layout-mode-field">
                        <span>Arrangement</span>
                        <select class="form-select" data-layout-mode>
                            <option value="seater">Seater</option>
                            <option value="sleeper">Sleeper</option>
                            <option value="mixed">Seater + sleeper</option>
                        </select>
                    </label>
                    <div class="layout-dimensions">
                        <label><span>Rows</span><input class="form-control" type="number" min="1" max="20" data-layout-rows></label>
                        <span>×</span>
                        <label><span>Columns</span><input class="form-control" type="number" min="1" max="12" data-layout-columns></label>
                    </div>
                    <button class="btn btn-light module-secondary-button" type="button" data-apply-grid><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Resize grid</button>
                </div>

                <div class="layout-editor-workspace">
                    <aside class="layout-palette" aria-label="Seat and interior element palette">
                        <div class="layout-palette-heading"><strong>Interior elements</strong><small>Drag onto a grid cell</small></div>
                        @foreach ($seatTypes as $type => $label)
                            <button class="layout-palette-item item-{{ $type }}" type="button" draggable="true" data-palette-type="{{ $type }}">
                                <span class="palette-icon-box">
                                    @if (in_array($type, ['regular_seat', 'semi_sleeper', 'ladies_seat', 'blocked_seat'], true))
                                        <svg viewBox="0 0 24 24" class="palette-seat-svg" aria-hidden="true">
                                            <rect x="4.5" y="2.5" width="15" height="13.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.6" />
                                            <path d="M2.5 8v8.5a4 4 0 0 0 4 4h11a4 4 0 0 0 4-4V8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                        </svg>
                                    @elseif ($type === 'sleeper_berth')
                                        <span class="palette-berth-icon" aria-hidden="true"><span></span></span>
                                    @elseif ($type === 'driver')
                                        <svg viewBox="0 0 24 24" class="palette-wheel-svg" aria-hidden="true">
                                            <circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8" />
                                            <circle cx="12" cy="12" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6" />
                                            <path d="M4.2 10.5h5.7M14.1 10.5h5.7M12 14.2v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                        </svg>
                                    @else
                                        @php
                                            $paletteIcon = match ($type) {
                                                'aisle', 'space' => 'bi-arrows-move',
                                                'stair' => 'bi-bar-chart-steps',
                                                'emergency_exit' => 'bi-box-arrow-up-right',
                                                'toilet' => 'bi-badge-wc',
                                                'pantry' => 'bi-cup-hot',
                                                'conductor' => 'bi-person-badge',
                                                default => 'bi-grid-3x3',
                                            };
                                        @endphp
                                        <i class="bi {{ $paletteIcon }}" aria-hidden="true"></i>
                                    @endif
                                </span>
                                <strong>{{ $label }}</strong>
                            </button>
                        @endforeach
                    </aside>

                    <div class="layout-canvas-column">
                        <div class="layout-grid-scroll">
                            <div class="bus-floor-plan bus-deck-card" data-bus-floor-plan aria-label="Vertical bus floor plan, front to rear">
                                <div class="bus-front-cap">
                                    <span class="bus-deck-title" data-deck-title>Lower deck</span>
                                    <div class="bus-driver-bay" data-driver-bay></div>
                                </div>
                                <div class="bus-cabin-row">
                                    <div class="bus-toilet-bay" data-toilet-bay aria-label="Behind-driver toilet bay"></div>
                                </div>
                                <div class="bus-plan-body">
                                    <div class="bus-front-exits" data-exit-rail="front" aria-label="Front door and exits"></div>
                                    <div class="bus-window-rail bus-window-rail-left" data-exit-rail="left" aria-label="Left-side windows and exits"></div>
                                    <div class="layout-grid-editor" data-layout-grid aria-label="Editable seat and berth positions"></div>
                                    <div class="bus-window-rail bus-window-rail-right" data-exit-rail="right" aria-label="Right-side windows and exits"></div>
                                </div>
                                <div class="bus-rear-cap">
                                    <span class="bus-cap-label">REAR</span>
                                    <div class="bus-rear-exits" data-exit-rail="rear" aria-label="Rear door and exits"></div>
                                </div>
                            </div>
                        </div>
                        <div class="layout-canvas-heading"><span data-grid-summary></span><span>FRONT TO REAR ↓</span></div>
                        <p class="layout-canvas-help"><i class="bi bi-lightbulb" aria-hidden="true"></i> Place seats, berths, and a toilet behind the driver seat. You can add multiple emergency exits on any window or door edge.</p>
                    </div>

                    <aside class="layout-properties">
                        <div class="layout-palette-heading"><strong>Selected element</strong><small data-selection-label>Select a grid item to edit its details.</small></div>
                        <div class="layout-properties-empty" data-properties-empty><i class="bi bi-cursor" aria-hidden="true"></i><span>No element selected</span></div>
                        <div class="layout-properties-fields" data-properties-fields hidden>
                            <label class="bus-form-field" data-seat-number-field><span>Seat / berth number</span><input class="form-control" type="text" maxlength="24" data-property="seat_number"></label>
                            <label class="bus-form-field"><span>Gender restriction</span><select class="form-select" data-property="gender_restriction"><option value="any">Any passenger</option><option value="women">Women only</option><option value="men">Men only</option></select></label>
                            <label class="bus-form-field"><span>Pricing category</span><input class="form-control" type="text" maxlength="40" placeholder="Standard, premium..." data-property="pricing_category"></label>
                            <label class="bus-form-field"><span>Seat price (optional)</span><input class="form-control" type="number" min="0" step="0.01" data-property="price"></label>
                            <label class="bus-form-field"><span>Booking state</span><select class="form-select" data-property="status"><option value="available">Available on layout</option><option value="blocked">Blocked</option></select></label>
                            <label class="bus-form-field" data-label-field><span>Space label</span><input class="form-control" type="text" maxlength="40" data-property="label"></label>
                            <div class="layout-exit-fields" data-exit-fields hidden>
                                <label class="bus-form-field"><span>Exit / window edge</span><select class="form-select" data-property="side"><option value="left">Left-side window</option><option value="right">Right-side window</option><option value="front">Front door / window</option><option value="rear">Rear door / window</option></select></label>
                                <label class="bus-form-field"><span>Position along edge (%)</span><input class="form-control" type="number" min="0" max="100" step="1" data-property="side_position"></label>
                            </div>
                            <label class="bus-form-field"><span>Rotation</span><select class="form-select" data-property="rotation"><option value="0">0°</option><option value="90">90°</option><option value="180">180°</option><option value="270">270°</option></select></label>
                            <div class="layout-item-position" data-item-position></div>
                            <button class="btn btn-outline-danger w-100" type="button" data-remove-item><i class="bi bi-trash3" aria-hidden="true"></i> Remove element</button>
                        </div>
                    </aside>
                </div>

                <div class="layout-save-bar">
                    <label class="layout-template-save">
                        <span>Save as reusable template <small>(optional)</small></span>
                        <input class="form-control" type="text" name="template_name" maxlength="100" placeholder="e.g. 2+1 AC Sleeper">
                    </label>
                    <button class="btn btn-primary module-primary-button" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> Save seat layouts</button>
                </div>
            </form>

            @if ($templates->isNotEmpty())
                <div class="saved-templates">
                    <div class="bus-form-section-heading">
                        <span class="form-section-icon form-icon-violet"><i class="bi bi-collection" aria-hidden="true"></i></span>
                        <div><h3>Reusable templates</h3><p>Apply a saved layout to a bus with the same number of decks.</p></div>
                    </div>
                    @foreach ($templates as $template)
                        <div class="saved-template-row">
                            <span><strong>{{ $template->name }}</strong><small>{{ $template->layout_data['total_decks'] }} {{ \Illuminate\Support\Str::plural('deck', $template->layout_data['total_decks']) }}</small></span>
                            <form method="POST" action="{{ route('admin.buses.seat-layouts.templates.apply', [$bus, $template]) }}" data-confirm-action="Replace the current bus layouts with this template?">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" type="submit">Apply</button>
                            </form>
                            <form method="POST" action="{{ route('admin.seat-layouts.templates.destroy', $template) }}" data-confirm-action="Delete this reusable layout template?">
                                @csrf @method('DELETE')
                                <button class="bus-action-button action-danger" type="submit" aria-label="Delete {{ $template->name }}" title="Delete template"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="layout-guide-column">
            <section class="module-panel layout-guide-panel">
                <div class="bus-form-section-heading">
                    <span class="form-section-icon form-icon-blue"><i class="bi bi-info-circle" aria-hidden="true"></i></span>
                    <div><h3>Layout guide</h3><p>Build your bus floor plan</p></div>
                </div>
                <ol class="layout-guide-list">
                    <li><span>1</span><div><strong>Set the grid</strong><small>Choose the number of rows and columns for this deck.</small></div></li>
                    <li><span>2</span><div><strong>Place elements</strong><small>Add seats, berths, aisles, exits and facilities.</small></div></li>
                    <li><span>3</span><div><strong>Configure seats</strong><small>Number seats and set pricing or gender restrictions.</small></div></li>
                    <li><span>4</span><div><strong>Save the layout</strong><small>Passenger capacity updates from the saved plan.</small></div></li>
                </ol>
            </section>
            <section class="module-panel layout-legend-panel">
                <h3>Capacity summary</h3>
                <div><span class="summary-dot summary-blue"></span><span>Seating capacity</span><strong data-seat-count>{{ $bus->total_seats }}</strong></div>
                <div><span class="summary-dot summary-violet"></span><span>Sleeper berths</span><strong data-berth-count>{{ $bus->total_berths }}</strong></div>
                <p>Blocked cells, aisles and facilities are not counted as passenger capacity.</p>
            </section>
            @if ($layouts->isNotEmpty())
                <section class="module-panel layout-duplicate-panel">
                    <h3>Duplicate a deck</h3>
                    <p>Copy a saved deck layout to another deck. Copied seat numbers are prefixed to remain unique.</p>
                    @foreach ($layouts as $layout)
                        @if ($bus->total_decks > 1)
                            <form method="POST" action="{{ route('admin.buses.seat-layouts.duplicate', [$bus, $layout]) }}" class="layout-duplicate-form">
                                @csrf
                                <label><span>Copy Deck {{ $layout->deck_number }} to</span>
                                    <select class="form-select" name="target_deck">
                                        @foreach (range(1, $bus->total_decks) as $targetDeck)
                                            @if ($targetDeck !== $layout->deck_number)
                                                <option value="{{ $targetDeck }}">Deck {{ $targetDeck }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </label>
                                <button class="btn btn-sm btn-light" type="submit" data-confirm-action="Overwrite the selected deck with a copy of this layout?">Duplicate</button>
                            </form>
                        @endif
                    @endforeach
                </section>
            @endif
        </aside>
    </div>

    <dialog class="bus-delete-dialog layout-preview-dialog" data-layout-preview-dialog>
        <div class="layout-preview-dialog-content">
            <div class="layout-preview-dialog-heading"><span><strong>Seat layout preview</strong><small>{{ $bus->bus_name }} · final unsaved preview</small></span><button class="bus-action-button" type="button" data-close-preview aria-label="Close preview"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
            <div class="layout-preview-decks" data-preview-decks></div>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('assets/admin/js/bus-management.js') }}" defer></script>
    <script src="{{ asset('assets/admin/js/seat-layout-builder.js') }}?v={{ filemtime(public_path('assets/admin/js/seat-layout-builder.js')) }}" defer></script>
@endpush
