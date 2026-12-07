@props(['amenities', 'limit' => 6, 'emptyMessage' => 'No amenities available.'])

<div class="amenity-display">
    @if ($amenities->isEmpty())
        <p class="amenity-empty-state">{{ $emptyMessage }}</p>
    @else
        <div class="amenity-display-grid">
            @foreach ($amenities->take($limit) as $amenity)
                <span class="amenity-display-item" title="{{ $amenity->description ?: $amenity->name }}">
                    @if ($amenity->image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="" loading="lazy">
                    @else
                        <i class="{{ $amenity->icon ?: 'bi bi-stars' }}" aria-hidden="true"></i>
                    @endif
                    <span>{{ $amenity->name }}</span>
                </span>
            @endforeach
        </div>
        @if ($amenities->count() > $limit)
            <details class="amenity-display-more">
                <summary><span>Show {{ $amenities->count() - $limit }} more</span><span>Show less</span></summary>
                <div class="amenity-display-grid">
                    @foreach ($amenities->skip($limit) as $amenity)
                        <span class="amenity-display-item" title="{{ $amenity->description ?: $amenity->name }}">
                            @if ($amenity->image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="" loading="lazy">
                            @else
                                <i class="{{ $amenity->icon ?: 'bi bi-stars' }}" aria-hidden="true"></i>
                            @endif
                            <span>{{ $amenity->name }}</span>
                        </span>
                    @endforeach
                </div>
            </details>
        @endif
    @endif
</div>
