@extends('admin.layouts.app')

@section('title', $amenity->name)
@section('page-title', 'Amenity Details')

@section('content')
    <div class="amenity-page-heading">
        <div>
            <span class="module-eyebrow">GLOBAL CATALOG / AMENITY</span>
            <h2>{{ $amenity->name }}</h2>
            <p>{{ $amenity->description ?: 'No description provided.' }}</p>
        </div>
        <div class="amenity-heading-actions">
            <a class="btn btn-light" href="{{ route('admin.amenities.index') }}">All amenities</a>
            <a class="btn btn-primary" href="{{ route('admin.amenities.edit', $amenity) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
        </div>
    </div>

    <section class="amenity-details-panel">
        <div class="amenity-detail-symbol">
            @if ($amenity->image)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="{{ $amenity->name }}">
            @else
                <i class="{{ $amenity->icon ?: 'bi bi-stars' }}" aria-hidden="true"></i>
            @endif
        </div>
        <dl class="amenity-details-grid">
            <div><dt>Slug</dt><dd><code>{{ $amenity->slug }}</code></dd></div>
            <div><dt>Category</dt><dd>{{ $amenity->category?->name ?: 'Uncategorized' }}</dd></div>
            <div><dt>Status</dt><dd><span class="amenity-status status-{{ $amenity->status }}">{{ ucfirst($amenity->status) }}</span></dd></div>
            <div><dt>Created</dt><dd>{{ $amenity->created_at->format('d M Y, g:i A') }}</dd></div>
            <div><dt>Assignments</dt><dd>{{ $amenity->assignments->count() }}</dd></div>
            <div><dt>Applicable modules</dt><dd>{{ $amenity->modules->map(fn ($module) => $modules[$module->module_key] ?? $module->module_key)->join(', ') ?: 'None' }}</dd></div>
        </dl>
    </section>
@endsection
