@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Tour' : 'Create Tour')
@section('page-title', $isEditing ? 'Edit Tour' : 'Create Tour')

@section('content')
    @php
        $existingStops = old('stops');
        $categoryPriceFields = [
            'seater_price' => 'seater',
            'sleeper_price' => 'sleeper',
            'semi_sleeper_price' => 'semi_sleeper',
            'upper_deck_price' => 'upper_deck',
            'lower_deck_price' => 'lower_deck',
            'ladies_seat_price' => 'ladies_seat',
            'individual_seat_price' => 'individual_seat',
            'child_ticket_price' => 'child',
        ];
        $storedCategoryPrices = $isEditing
            ? $tour->pricingRules
                ->whereNull('boarding_stop_id')
                ->whereNull('dropping_stop_id')
                ->pluck('price', 'pricing_category')
                ->all()
            : [];

        if ($existingStops === null) {
            $existingStops = $isEditing ? $tour->stops->map(fn ($stop) => [
                'stop_name' => $stop->stop_name,
                'stop_sequence' => $stop->stop_sequence,
                'address' => $stop->address,
                'pickup_enabled' => $stop->pickup_enabled,
                'drop_enabled' => $stop->drop_enabled,
                'expected_arrival_time' => $stop->expected_arrival_at?->format('H:i'),
                'expected_departure_time' => $stop->expected_departure_at?->format('H:i'),
                'boarding_instructions' => $stop->boarding_instructions,
                'boarding_contact_number' => $stop->boarding_contact_number,
            ])->toArray() : [];
        }
    @endphp
    <form class="tour-wizard" method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.tours.update', $tour) : route('admin.tours.store') }}" data-tour-wizard>
        @csrf
        @if ($isEditing) @method('PUT') @endif

        <div class="tour-wizard-progress">
            @foreach (['Details', 'Bus', 'Staff', 'Schedule', 'Stops', 'Pricing', 'Preview'] as $index => $label)
                <button type="button" class="tour-step {{ $loop->first ? 'active' : '' }}" data-tour-step-button="{{ $index }}">
                    <span>{{ $index + 1 }}</span>{{ $label }}
                </button>
            @endforeach
        </div>

        <section class="module-panel tour-step-panel" data-tour-step="0">
            <h3>Basic tour information</h3>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Tour name *</label><input class="form-control" name="tour_name" value="{{ old('tour_name', $tour->tour_name) }}" required></div>
                <div class="col-md-6"><label class="form-label">Tour code *</label><input class="form-control" name="tour_code" value="{{ old('tour_code', $tourCode) }}" required></div>
                <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3">{{ old('description', $tour->description) }}</textarea></div>
                <div class="col-md-4"><label class="form-label">Tour category *</label><select class="form-select" name="category" required>@foreach ($categories as $value => $label)<option value="{{ $value }}" @selected(old('category', $tour->category) === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Journey type *</label><select class="form-select" name="journey_type" required>@foreach ($journeyTypes as $value => $label)<option value="{{ $value }}" @selected(old('journey_type', $tour->journey_type) === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Tour status *</label><select class="form-select" name="status" required>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $tour->status) === $value)>{{ $label }}</option>@endforeach</select></div>
            </div>
            <div class="bus-upload-grid">
                <div class="bus-upload-card">
                    <span class="bus-form-label">Primary tour image</span>
                    <label class="bus-upload-drop">
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <strong>Choose a primary image</strong>
                        <small>JPG, PNG or WebP · Max 5 MB</small>
                        <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp" data-image-preview>
                    </label>
                    <span class="upload-preview" data-preview-target="main_image">
                        @if ($tour->main_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tour->main_image) }}" alt="Current primary tour image">
                        @endif
                    </span>
                    @if ($isEditing && $tour->main_image)
                        <label class="form-check-label"><input class="form-check-input" type="checkbox" name="remove_main_image" value="1" @checked(old('remove_main_image'))> Remove current primary image</label>
                    @endif
                    @error('main_image')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="bus-upload-card">
                    <span class="bus-form-label">Secondary tour images <small>(up to 4)</small></span>
                    <label class="bus-upload-drop">
                        <i class="bi bi-images" aria-hidden="true"></i>
                        <strong>Add secondary images</strong>
                        <small>Select multiple · JPG, PNG or WebP · Max 5 MB each</small>
                        <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview>
                    </label>
                    @error('gallery_images')<small class="field-error">{{ $message }}</small>@enderror
                    @error('gallery_images.*')<small class="field-error">{{ $message }}</small>@enderror
                    @error('remove_images')<small class="field-error">{{ $message }}</small>@enderror
                    @if ($isEditing && $tour->images->isNotEmpty())
                        <div class="existing-gallery">
                            @foreach ($tour->images as $image)
                                <label>
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="Secondary tour image">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, old('remove_images', [])))>
                                    <span>Remove</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <span class="upload-preview gallery-preview" data-preview-target="gallery_images"></span>
                </div>
            </div>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="1">
            <h3>Select an active bus</h3>
            <div class="tour-bus-grid">
                @foreach ($buses as $bus)
                    <div class="tour-bus-option">
                        <label class="tour-bus-card">
                            <input type="radio" name="bus_id" value="{{ $bus->id }}" @checked((int) old('bus_id', $tour->bus_id) === $bus->id)>
                            <span class="tour-bus-card-copy">
                                <strong>{{ $bus->bus_name }}</strong><small>{{ $bus->registration_number }} · {{ config('buses.types.'.$bus->bus_type, $bus->bus_type) }}</small>
                                <span>{{ $bus->total_seats }} seats · {{ $bus->total_berths }} berths · {{ $bus->total_decks }} deck(s)</span>
                                <em>{{ $bus->manufacturer ?: 'Manufacturer not set' }}</em>
                            </span>
                        </label>
                        @if ($bus->amenities->isNotEmpty())
                            <div class="tour-bus-option-amenities">
                                <strong>Bus amenities</strong>
                                <x-amenity-display :amenities="$bus->amenities" :limit="3" />
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="tour-specific-amenities">
                <h4>Tour amenities</h4>
                <p class="field-hint">Select what travelers receive on this tour, such as food or water. Bus amenities remain separate.</p>
                <x-amenity-selector :amenities="$amenities" :selected="old('amenity_ids', $selectedAmenityIds)" />
            </div>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="2">
            <h3>Driver and conductor assignment</h3>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Primary driver</label><select class="form-select" name="primary_driver_id"><option value="">Select driver</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" @selected((string) old('primary_driver_id', $tour->primary_driver_id) === (string) $driver->id)>{{ $driver->name }} · {{ $driver->email }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Secondary driver</label><select class="form-select" name="secondary_driver_id"><option value="">Optional</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" @selected((string) old('secondary_driver_id', $tour->secondary_driver_id) === (string) $driver->id)>{{ $driver->name }} · {{ $driver->email }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Driver instructions</label><textarea class="form-control" name="driver_instructions" rows="2">{{ old('driver_instructions', $tour->driver_instructions) }}</textarea></div><div class="col-md-4"><label class="form-label">Conductor</label><select class="form-select" name="conductor_id"><option value="">Select conductor</option>@foreach($conductors as $conductor)<option value="{{ $conductor->id }}" @selected((string) old('conductor_id', $tour->conductor_id) === (string) $conductor->id)>{{ $conductor->name }} · {{ $conductor->email }}</option>@endforeach</select></div>
            </div>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="3">
            <h3>Journey schedule</h3>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Departure date *</label><input class="form-control" type="date" name="departure_date" value="{{ old('departure_date', optional($tour->departure_date)->format('Y-m-d')) }}" required></div>
                <div class="col-md-3"><label class="form-label">Departure time *</label><input class="form-control" type="time" name="departure_time" value="{{ old('departure_time', substr((string) $tour->departure_time, 0, 5)) }}" required></div>
                <div class="col-md-3"><label class="form-label">Arrival date *</label><input class="form-control" type="date" name="arrival_date" value="{{ old('arrival_date', optional($tour->arrival_date)->format('Y-m-d')) }}" required></div>
                <div class="col-md-3"><label class="form-label">Arrival time *</label><input class="form-control" type="time" name="arrival_time" value="{{ old('arrival_time', substr((string) $tour->arrival_time, 0, 5)) }}" required></div>
                <div class="col-md-3"><label class="form-label">Reporting time</label><input class="form-control" type="time" name="reporting_time" value="{{ old('reporting_time', substr((string) $tour->reporting_time, 0, 5)) }}"></div>
                <div class="col-md-3"><label class="form-label">Boarding starts</label><input class="form-control" type="time" name="boarding_start_time" value="{{ old('boarding_start_time', substr((string) $tour->boarding_start_time, 0, 5)) }}"></div>
                <div class="col-md-3"><label class="form-label">Boarding closes</label><input class="form-control" type="time" name="boarding_closing_time" value="{{ old('boarding_closing_time', substr((string) $tour->boarding_closing_time, 0, 5)) }}"></div>
            </div>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="4">
            <h3>Route and stop configuration</h3>
            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="form-label">Source</label><input class="form-control" name="source" value="{{ old('source', $tour->source) }}"></div>
                <div class="col-md-4"><label class="form-label">Destination</label><input class="form-control" name="destination" value="{{ old('destination', $tour->destination) }}"></div>
                <div class="col-md-4"><label class="form-label">Distance (km)</label><input class="form-control" type="number" min="0" step="0.01" name="distance_km" value="{{ old('distance_km', $tour->distance_km) }}"></div>
            </div>
            <div data-tour-stops>
                @foreach ($existingStops as $index => $stop)
                    <div class="tour-stop-row" data-tour-stop>
                        <input type="hidden" name="stops[{{ $index }}][stop_sequence]" value="{{ $index + 1 }}">
                        <input class="form-control" name="stops[{{ $index }}][stop_name]" placeholder="Stop name" value="{{ $stop['stop_name'] ?? '' }}">
                        <input class="form-control" name="stops[{{ $index }}][address]" placeholder="Address" value="{{ $stop['address'] ?? '' }}">
                        <input class="form-control" type="time" name="stops[{{ $index }}][expected_arrival_time]" value="{{ $stop['expected_arrival_time'] ?? '' }}" aria-label="Arrival time">
                        <input class="form-control" type="time" name="stops[{{ $index }}][expected_departure_time]" value="{{ $stop['expected_departure_time'] ?? '' }}" aria-label="Departure time">
                        <label><input type="checkbox" name="stops[{{ $index }}][pickup_enabled]" value="1" @checked((bool) ($stop['pickup_enabled'] ?? true))> Pickup</label>
                        <label><input type="checkbox" name="stops[{{ $index }}][drop_enabled]" value="1" @checked((bool) ($stop['drop_enabled'] ?? true))> Drop</label>
                        <input class="form-control" name="stops[{{ $index }}][boarding_instructions]" placeholder="Boarding instructions" value="{{ $stop['boarding_instructions'] ?? '' }}">
                        <button class="bus-action-button action-danger" type="button" data-remove-tour-stop title="Remove"><i class="bi bi-trash3"></i></button>
                    </div>
                @endforeach
            </div>
            <button class="btn btn-light" type="button" data-add-tour-stop><i class="bi bi-plus-lg"></i> Add stop</button>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="5">
            <h3>Flexible ticket pricing</h3>
            <div class="row g-3">
                @foreach ([
                    'base_price' => 'Base ticket price', 'seater_price' => 'Seater price', 'sleeper_price' => 'Sleeper price',
                    'semi_sleeper_price' => 'Semi-sleeper price', 'upper_deck_price' => 'Upper deck price', 'lower_deck_price' => 'Lower deck price',
                    'ladies_seat_price' => 'Ladies seat price', 'individual_seat_price' => 'Individual seat price', 'child_ticket_price' => 'Child ticket price',
                ] as $name => $label)
                    <div class="col-md-4"><label class="form-label">{{ $label }}</label><input class="form-control" type="number" min="0" step="0.01" name="{{ $name }}" value="{{ old($name, $name === 'base_price' ? $tour->base_price : ($storedCategoryPrices[$categoryPriceFields[$name] ?? ''] ?? '')) }}"></div>
                @endforeach
                <div class="col-md-4">
                    <label class="form-label" for="online_payment_percentage">Online payment due at booking (%) *</label>
                    <input class="form-control" id="online_payment_percentage" type="number" name="online_payment_percentage" min="0" max="100" step="0.01" value="{{ old('online_payment_percentage', $tour->online_payment_percentage) }}" required>
                    <small class="field-hint">This percentage of the total booking fare is due online. Defaults to 20%.</small>
                </div>
            </div>
            <p class="field-hint mt-3">Seat fare priority: configured tour seat/deck fare, then the bus seat-layout price, then the base ticket price.</p>
            <hr>
            <h4>Boarding and dropping fare rules</h4>
            <div data-pricing-rules>
                @foreach (old('pricing_rules', []) as $index => $rule)
                    <div class="tour-pricing-row">
                        <input class="form-control" name="pricing_rules[{{ $index }}][boarding_stop_id]" value="{{ $rule['boarding_stop_id'] ?? '' }}" placeholder="Boarding stop ID">
                        <input class="form-control" name="pricing_rules[{{ $index }}][dropping_stop_id]" value="{{ $rule['dropping_stop_id'] ?? '' }}" placeholder="Dropping stop ID">
                        <input class="form-control" name="pricing_rules[{{ $index }}][seat_type]" value="{{ $rule['seat_type'] ?? '' }}" placeholder="Seat type">
                        <input class="form-control" name="pricing_rules[{{ $index }}][seat_number]" value="{{ $rule['seat_number'] ?? '' }}" placeholder="Individual seat">
                        <input class="form-control" type="number" min="0" step="0.01" name="pricing_rules[{{ $index }}][price]" value="{{ $rule['price'] ?? '' }}" placeholder="Fare">
                        <button class="bus-action-button action-danger" type="button" data-remove-pricing><i class="bi bi-trash3"></i></button>
                    </div>
                @endforeach
            </div>
            <button class="btn btn-light" type="button" data-add-pricing><i class="bi bi-plus-lg"></i> Add fare rule</button>
        </section>

        <section class="module-panel tour-step-panel d-none" data-tour-step="6">
            <h3>Final tour preview</h3>
            <p>Review the information on the previous steps before saving or publishing this tour. Seat inventory will be generated automatically and preserved independently from the bus layout.</p>
            <div class="tour-preview-actions">
                <button class="btn btn-light" type="submit" name="status" value="draft">Save as Draft</button>
                <button class="btn btn-primary" type="submit" name="status" value="published">Publish Tour</button>
            </div>
        </section>

        <div class="tour-wizard-actions">
            <button class="btn btn-light d-none" type="button" data-tour-prev>Previous</button>
            <button class="btn btn-primary ms-auto" type="button" data-tour-next>Continue</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/admin/js/tour-management.js') }}" defer></script>
@endpush
