@props(['name' => 'icon', 'value' => null, 'icons' => []])

<div class="amenity-icon-picker" data-icon-picker>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-icon-value>
    <label class="amenity-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" class="form-control" placeholder="Search icons" aria-label="Search icons" data-icon-search>
    </label>
    <div class="amenity-icon-picker-grid" role="list">
        @foreach ($icons as $iconClass => $iconLabel)
            <button
                class="amenity-icon-option {{ $value === $iconClass ? 'active' : '' }}"
                type="button"
                title="{{ $iconLabel }}"
                aria-label="{{ $iconLabel }}"
                data-icon-option
                data-icon-class="{{ $iconClass }}"
                data-icon-label="{{ mb_strtolower($iconLabel) }}"
            >
                <i class="{{ $iconClass }}" aria-hidden="true"></i><span>{{ $iconLabel }}</span>
            </button>
        @endforeach
    </div>
    <div class="amenity-icon-preview">
        <span>Selected icon</span>
        <i class="{{ $value ?: 'bi bi-stars' }}" aria-hidden="true" data-icon-preview></i>
        <button class="amenity-icon-clear" type="button" data-icon-clear>Clear</button>
    </div>
</div>
