@extends('admin.layouts.app')

@section('title', 'Amenity Categories')
@section('page-title', 'Amenity Categories')

@section('content')
    <div class="amenity-page-heading">
        <div>
            <span class="module-eyebrow">GLOBAL CATALOG</span>
            <h2>Amenity categories</h2>
            <p>Organize the shared amenity catalog. Categories containing amenities cannot be deleted.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.amenity-categories.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add category</a>
    </div>

    <section class="amenity-table-panel">
        <div class="amenity-table-scroll">
            <table class="table amenity-table align-middle">
                <thead><tr><th>Category</th><th>Slug</th><th>Amenities</th><th>Status</th><th>Sort order</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><span class="amenity-table-identity"><span class="amenity-table-icon"><i class="{{ $category->icon ?: 'bi bi-folder' }}" aria-hidden="true"></i></span><strong>{{ $category->name }}</strong></span></td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td>{{ $category->amenities_count }}</td>
                            <td><span class="amenity-status status-{{ $category->status }}">{{ ucfirst($category->status) }}</span></td>
                            <td>{{ $category->sort_order }}</td>
                            <td>
                                <div class="amenity-row-actions">
                                    <a class="btn btn-sm btn-light" href="{{ route('admin.amenity-categories.edit', $category) }}" aria-label="Edit {{ $category->name }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.amenity-categories.status', $category) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $category->status === 'active' ? 'inactive' : 'active' }}">
                                        <button class="btn btn-sm btn-light" type="submit" aria-label="{{ $category->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $category->name }}"><i class="bi {{ $category->status === 'active' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.amenity-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $category->name }}"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="amenity-empty-cell">No categories have been created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="amenity-pagination">{{ $categories->links() }}</div>
    </section>
@endsection
