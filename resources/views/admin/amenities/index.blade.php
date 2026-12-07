@extends('admin.layouts.app')

@section('title', 'Amenities Management')
@section('page-title', 'Amenities Management')

@section('content')
    <div class="amenity-page-heading">
        <div>
            <span class="module-eyebrow">GLOBAL CATALOG</span>
            <h2>Manage amenities</h2>
            <p>Create reusable amenities and control the modules that can select them.</p>
        </div>
        <div class="amenity-heading-actions">
            <a class="btn btn-light" href="{{ route('admin.amenity-categories.index') }}"><i class="bi bi-folder2-open" aria-hidden="true"></i> Categories</a>
            <a class="btn btn-primary" href="{{ route('admin.amenities.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add amenity</a>
        </div>
    </div>

    <div class="amenity-stat-grid">
        <article><span>Total amenities</span><strong>{{ number_format($statistics['total']) }}</strong></article>
        <article><span>Active</span><strong>{{ number_format($statistics['active']) }}</strong></article>
        <article><span>Inactive</span><strong>{{ number_format($statistics['inactive']) }}</strong></article>
        <article><span>Categories</span><strong>{{ number_format($statistics['categories']) }}</strong></article>
        <article><span>Assignments</span><strong>{{ number_format($statistics['assignments']) }}</strong></article>
    </div>

    <form class="admin-filter-bar amenity-filter-panel" method="GET" action="{{ route('admin.amenities.index') }}">
        <label class="amenity-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, slug or description">
        </label>
        <select class="form-select" name="category_id" aria-label="Filter by category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select class="form-select" name="module" aria-label="Filter by module">
            <option value="">All modules</option>
            @foreach ($modules as $key => $label)
                <option value="{{ $key }}" @selected(($filters['module'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select class="form-select" name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
        </select>
        <select class="form-select" name="sort" aria-label="Sort amenities">
            @foreach (['sort_order' => 'Sort order', 'name' => 'Name', 'status' => 'Status', 'created_at' => 'Created date'] as $sortKey => $sortLabel)
                <option value="{{ $sortKey }}" @selected(($filters['sort'] ?? 'sort_order') === $sortKey)>{{ $sortLabel }}</option>
            @endforeach
        </select>
        <select class="form-select" name="direction" aria-label="Sort direction">
            <option value="asc" @selected(($filters['direction'] ?? 'asc') === 'asc')>Ascending</option>
            <option value="desc" @selected(($filters['direction'] ?? 'asc') === 'desc')>Descending</option>
        </select>
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-light" href="{{ route('admin.amenities.index') }}">Reset</a>
    </form>

    <section class="amenity-table-panel">
        <div class="amenity-table-scroll">
            <table class="table amenity-table align-middle">
                <thead>
                    <tr>
                        <th>Amenity</th><th>Slug</th><th>Category</th><th>Applicable modules</th><th>Status</th><th>Created</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($amenities as $amenity)
                        <tr>
                            <td>
                                <div class="amenity-table-identity">
                                    <span class="amenity-table-icon">
                                        @if ($amenity->image)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="" loading="lazy">
                                        @else
                                            <i class="{{ $amenity->icon ?: 'bi bi-stars' }}" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span><strong>{{ $amenity->name }}</strong><small>{{ \Illuminate\Support\Str::limit($amenity->description ?: 'No description', 62) }}</small></span>
                                </div>
                            </td>
                            <td><code>{{ $amenity->slug }}</code></td>
                            <td>{{ $amenity->category?->name ?: 'Uncategorized' }}</td>
                            <td>
                                <div class="amenity-module-badges">
                                    @forelse ($amenity->modules as $module)
                                        <span>{{ $modules[$module->module_key] ?? $module->module_key }}</span>
                                    @empty
                                        <span>None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td><span class="amenity-status status-{{ $amenity->status }}">{{ ucfirst($amenity->status) }}</span></td>
                            <td>{{ $amenity->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="amenity-row-actions">
                                    <a class="btn btn-sm btn-light" href="{{ route('admin.amenities.show', $amenity) }}" aria-label="View {{ $amenity->name }}"><i class="bi bi-eye"></i></a>
                                    <a class="btn btn-sm btn-light" href="{{ route('admin.amenities.edit', $amenity) }}" aria-label="Edit {{ $amenity->name }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.amenities.status', $amenity) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $amenity->status === 'active' ? 'inactive' : 'active' }}">
                                        <button class="btn btn-sm btn-light" type="submit" aria-label="{{ $amenity->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $amenity->name }}"><i class="bi {{ $amenity->status === 'active' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.amenities.destroy', $amenity) }}" onsubmit="return confirm('Delete this amenity?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $amenity->name }}"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="amenity-empty-cell" colspan="7">No amenities match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="amenity-pagination">{{ $amenities->links() }}</div>
    </section>
@endsection
