@props(['amenities', 'selected' => [], 'fieldName' => 'amenity_ids'])

@php
    $selectedIds = collect($selected)->map(fn ($id) => (int) $id)->all();
    $amenityGroups = $amenities->groupBy(fn ($amenity) => $amenity->category?->name ?? 'Uncategorized');
@endphp

<div class="amenity-selector" data-amenity-selector>
    <div class="amenity-selector-toolbar">
        <label class="amenity-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" class="form-control" placeholder="Search amenities" aria-label="Search amenities" data-amenity-search>
        </label>
        <span class="amenity-selected-count" data-amenity-selected-count>0 selected</span>
    </div>
    @error($fieldName)<small class="field-error">{{ $message }}</small>@enderror

    @forelse ($amenityGroups as $categoryName => $categoryAmenities)
        <section class="amenity-selector-group" data-amenity-category>
            <div class="amenity-selector-group-heading">
                <h4>{{ $categoryName }}</h4>
                <button class="amenity-select-category" type="button" data-select-category>Select available</button>
            </div>
            <div class="amenity-selector-options">
                @foreach ($categoryAmenities as $amenity)
                    @php
                        $isChecked = in_array($amenity->id, $selectedIds, true);
                        $isActive = $amenity->status === 'active';
                    @endphp
                    <label class="amenity-selector-option {{ $isChecked ? 'is-selected' : '' }}" data-amenity-option data-amenity-search-text="{{ mb_strtolower($amenity->name.' '.$amenity->description) }}">
                        <input
                            type="checkbox"
                            name="{{ $fieldName }}[]"
                            value="{{ $amenity->id }}"
                            @checked($isChecked)
                            @disabled(! $isActive)
                            data-amenity-checkbox
                        >
                        <span class="amenity-selector-icon">
                            @if ($amenity->image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="" loading="lazy">
                            @else
                                <i class="{{ $amenity->icon ?: 'bi bi-stars' }}" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="amenity-selector-copy">
                            <strong>{{ $amenity->name }}</strong>
                            @if (! $isActive)
                                <small>Inactive · existing assignment retained</small>
                            @elseif ($amenity->description)
                                <small>{{ $amenity->description }}</small>
                            @endif
                        </span>
                    </label>
                    @error($fieldName.'.'.$loop->index)<small class="field-error">{{ $message }}</small>@enderror
                @endforeach
            </div>
        </section>
    @empty
        <p class="amenity-empty-state">No active amenities are registered for this module yet. <a href="{{ route('admin.amenities.create') }}">Create an amenity</a>.</p>
    @endforelse

    <div class="amenity-selected-summary" aria-live="polite">
        <strong>Selected amenities</strong>
        <div data-amenity-selected-list><span class="text-muted">None selected</span></div>
    </div>
</div>
