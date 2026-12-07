@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Bus' : 'Add New Bus')
@section('page-title', $isEditing ? 'Edit Bus' : 'Add New Bus')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">FLEET OPERATIONS</span>
            <h2>{{ $isEditing ? 'Edit bus details' : 'Add a new bus' }}</h2>
            <p>Enter the vehicle details, specifications and staff assignments.</p>
        </div>
        <a class="btn btn-light module-secondary-button" href="{{ route('admin.buses.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to buses</a>
    </div>

    <form
        class="bus-form"
        method="POST"
        action="{{ $isEditing ? route('admin.buses.update', $bus) : route('admin.buses.store') }}"
        enctype="multipart/form-data"
        data-bus-wizard
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <div class="bus-wizard-progress" role="tablist" aria-label="Bus information steps">
            <button class="wizard-step active" type="button" data-wizard-tab="0" role="tab" aria-selected="true">
                <span>01</span><strong>Bus information</strong>
            </button>
            <span class="wizard-step-line"></span>
            <button class="wizard-step" type="button" data-wizard-tab="1" role="tab" aria-selected="false">
                <span>02</span><strong>Specifications</strong>
            </button>
            <span class="wizard-step-line"></span>
            <button class="wizard-step" type="button" data-wizard-tab="2" role="tab" aria-selected="false">
                <span>03</span><strong>Team & status</strong>
            </button>
        </div>

        <section class="module-panel bus-form-section" data-wizard-panel="0" aria-labelledby="basic-info-title">
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-blue"><i class="bi bi-info-circle" aria-hidden="true"></i></span>
                <div><h3 id="basic-info-title">Basic bus information</h3><p>Identify the vehicle and its operator.</p></div>
            </div>
            <div class="bus-form-grid">
                <label class="bus-form-field">
                    <span>Bus name <b>*</b></span>
                    <input class="form-control" name="bus_name" value="{{ old('bus_name', $bus->bus_name) }}" maxlength="120" required>
                    @error('bus_name')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Registration number <b>*</b></span>
                    <input class="form-control text-uppercase" name="registration_number" value="{{ old('registration_number', $bus->registration_number) }}" placeholder="e.g. MH12AB1234" maxlength="40" required>
                    @error('registration_number')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Operator / company <b>*</b></span>
                    <input class="form-control" name="operator_name" value="{{ old('operator_name', $bus->operator_name) }}" maxlength="160" required>
                    @error('operator_name')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Bus model</span>
                    <input class="form-control" name="bus_model" value="{{ old('bus_model', $bus->bus_model) }}" maxlength="120" placeholder="e.g. Volvo 9400">
                </label>
                <label class="bus-form-field">
                    <span>Manufacturer</span>
                    <input class="form-control" name="manufacturer" value="{{ old('manufacturer', $bus->manufacturer) }}" maxlength="120" placeholder="e.g. Volvo">
                </label>
                <label class="bus-form-field">
                    <span>Manufacturing year</span>
                    <input class="form-control" type="number" name="manufacturing_year" value="{{ old('manufacturing_year', $bus->manufacturing_year) }}" min="1950" max="{{ now()->year + 1 }}" placeholder="{{ now()->year }}">
                </label>
                <label class="bus-form-field">
                    <span>Bus type <b>*</b></span>
                    <select class="form-select" name="bus_type" required>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('bus_type', $bus->bus_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('bus_type')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <fieldset class="bus-form-field bus-category-field">
                    <legend>Bus categories <b>*</b></legend>
                    <div class="bus-category-options">
                        @foreach ($categories as $value => $label)
                            <label class="bus-choice-chip">
                                <input type="checkbox" name="categories[]" value="{{ $value }}" @checked(in_array($value, old('categories', $bus->categories ?? []), true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('categories')<small class="field-error">{{ $message }}</small>@enderror
                    @error('categories.*')<small class="field-error">{{ $message }}</small>@enderror
                </fieldset>
                <label class="bus-form-field bus-full-field">
                    <span>Description</span>
                    <textarea class="form-control" name="description" rows="3" maxlength="5000" placeholder="Describe this bus for your operations team...">{{ old('description', $bus->description) }}</textarea>
                </label>
            </div>

            <div class="bus-upload-grid">
                <label class="bus-upload-card">
                    <span class="bus-form-label">Main bus image</span>
                    <span class="bus-upload-drop">
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <strong>Choose a cover image</strong>
                        <small>JPG, PNG or WebP · Max 5 MB</small>
                        <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp" data-image-preview>
                    </span>
                    <span class="upload-preview" data-preview-target="main_image">
                        @if ($bus->main_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($bus->main_image) }}" alt="Current main bus image">
                        @endif
                    </span>
                    @error('main_image')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-upload-card">
                    <span class="bus-form-label">Gallery images <small>(up to 12)</small></span>
                    <span class="bus-upload-drop">
                        <i class="bi bi-images" aria-hidden="true"></i>
                        <strong>Add gallery images</strong>
                        <small>Select multiple · JPG, PNG or WebP · Max 5 MB each</small>
                        <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview>
                    </span>
                    @error('gallery_images.*')<small class="field-error">{{ $message }}</small>@enderror
                    @if ($bus->exists && $bus->images->isNotEmpty())
                        <div class="existing-gallery">
                            @foreach ($bus->images as $image)
                                <label>
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="Bus gallery image">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}">
                                    <span>Remove</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <span class="upload-preview gallery-preview" data-preview-target="gallery_images"></span>
                </label>
            </div>
        </section>

        <section class="module-panel bus-form-section" data-wizard-panel="1" aria-labelledby="specifications-title" hidden>
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-violet"><i class="bi bi-sliders" aria-hidden="true"></i></span>
                <div><h3 id="specifications-title">Bus specifications</h3><p>Set the physical capacities and passenger amenities.</p></div>
            </div>
            <div class="bus-form-grid bus-specification-grid">
                <label class="bus-form-field">
                    <span>Total seating capacity <b>*</b></span>
                    <input class="form-control" type="number" name="total_seats" value="{{ old('total_seats', $bus->total_seats) }}" min="0" max="100" required>
                </label>
                <label class="bus-form-field">
                    <span>Total sleeper berths <b>*</b></span>
                    <input class="form-control" type="number" name="total_berths" value="{{ old('total_berths', $bus->total_berths) }}" min="0" max="100" required>
                </label>
                <label class="bus-form-field">
                    <span>Number of decks <b>*</b></span>
                    <select class="form-select" name="total_decks" required>
                        <option value="1" @selected((int) old('total_decks', $bus->total_decks) === 1)>Single deck</option>
                        <option value="2" @selected((int) old('total_decks', $bus->total_decks) === 2)>Double deck</option>
                    </select>
                </label>
                <label class="bus-form-field">
                    <span>Rows <b>*</b></span>
                    <input class="form-control" type="number" name="number_of_rows" value="{{ old('number_of_rows', $bus->number_of_rows) }}" min="1" max="20" required>
                </label>
                <label class="bus-form-field">
                    <span>Columns <b>*</b></span>
                    <input class="form-control" type="number" name="number_of_columns" value="{{ old('number_of_columns', $bus->number_of_columns) }}" min="1" max="12" required>
                </label>
                <label class="bus-form-field">
                    <span>Fuel type</span>
                    <select class="form-select" name="fuel_type">
                        <option value="">Select fuel type</option>
                        @foreach ($fuelTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('fuel_type', $bus->fuel_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="bus-form-field">
                <span class="bus-form-label">Bus amenities</span>
                <x-amenity-selector :amenities="$amenities" :selected="old('amenity_ids', $selectedAmenityIds)" />
            </div>
        </section>

        <section class="module-panel bus-form-section" data-wizard-panel="2" aria-labelledby="team-status-title" hidden>
            <div class="bus-form-section-heading">
                <span class="form-section-icon form-icon-green"><i class="bi bi-people" aria-hidden="true"></i></span>
                <div><h3 id="team-status-title">Team & status</h3><p>Assign staff accounts and set fleet availability.</p></div>
            </div>
            <div class="bus-form-grid">
                <label class="bus-form-field">
                    <span>Primary driver</span>
                    <select class="form-select" name="primary_driver_id">
                        <option value="">Unassigned</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((string) old('primary_driver_id', $bus->primary_driver_id) === (string) $driver->id)>{{ $driver->name }} · {{ $driver->email }}</option>
                        @endforeach
                    </select>
                    @if ($drivers->isEmpty())<small class="field-hint">No driver accounts exist yet. Assign an existing user the Driver role to make them selectable.</small>@endif
                    @error('primary_driver_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Secondary driver <small>(optional)</small></span>
                    <select class="form-select" name="secondary_driver_id">
                        <option value="">None</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((string) old('secondary_driver_id', $bus->secondary_driver_id) === (string) $driver->id)>{{ $driver->name }} · {{ $driver->email }}</option>
                        @endforeach
                    </select>
                    @error('secondary_driver_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Conductor</span>
                    <select class="form-select" name="conductor_id">
                        <option value="">Unassigned</option>
                        @foreach ($conductors as $conductor)
                            <option value="{{ $conductor->id }}" @selected((string) old('conductor_id', $bus->conductor_id) === (string) $conductor->id)>{{ $conductor->name }} · {{ $conductor->email }}</option>
                        @endforeach
                    </select>
                    @if ($conductors->isEmpty())<small class="field-hint">No conductor accounts exist yet. Assign an existing user the Conductor role to make them selectable.</small>@endif
                    @error('conductor_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="bus-form-field">
                    <span>Bus status <b>*</b></span>
                    <select class="form-select" name="status" required>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $bus->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="field-hint">Inactive and maintenance buses are excluded from future tour assignment options.</small>
                    @error('status')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>

            <div class="bus-readiness-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span><strong>Next step: seat layout</strong> Save this bus, then use Manage Seat Layout to build its permanent physical floor plan. Tour-specific seat availability is not stored here.</span>
            </div>
        </section>

        <div class="bus-wizard-actions">
            <a class="btn btn-light module-secondary-button" href="{{ route('admin.buses.index') }}">Cancel</a>
            <div>
                <button class="btn btn-light module-secondary-button" type="button" data-wizard-previous hidden><i class="bi bi-arrow-left" aria-hidden="true"></i> Previous</button>
                <button class="btn btn-primary module-primary-button" type="button" data-wizard-next>Continue <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                <button class="btn btn-primary module-primary-button" type="submit" data-wizard-submit hidden><i class="bi bi-check-lg" aria-hidden="true"></i> {{ $isEditing ? 'Save changes' : 'Create bus' }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/admin/js/bus-management.js') }}" defer></script>
@endpush
