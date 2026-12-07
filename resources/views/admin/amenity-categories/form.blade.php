@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Amenity Category' : 'Add Amenity Category')
@section('page-title', $isEditing ? 'Edit Amenity Category' : 'Add Amenity Category')

@section('content')
    <div class="amenity-page-heading">
        <div>
            <span class="module-eyebrow">GLOBAL CATALOG</span>
            <h2>{{ $isEditing ? 'Edit category' : 'Create category' }}</h2>
            <p>Categories are shared across every module that uses the amenity catalog.</p>
        </div>
        <a class="btn btn-light" href="{{ route('admin.amenity-categories.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to categories</a>
    </div>

    <form class="amenity-form" method="POST" action="{{ $isEditing ? route('admin.amenity-categories.update', $category) : route('admin.amenity-categories.store') }}">
        @csrf
        @if ($isEditing) @method('PUT') @endif

        <section class="amenity-form-panel">
            <h3>Category information</h3>
            <div class="amenity-form-grid">
                <label class="amenity-field">
                    <span>Name <b>*</b></span>
                    <input class="form-control" name="name" value="{{ old('name', $category->name) }}" maxlength="100" required data-slug-source>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="amenity-field">
                    <span>Slug</span>
                    <input class="form-control" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="120" data-slug-target>
                    @error('slug')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="amenity-field amenity-field-wide">
                    <span>Description</span>
                    <textarea class="form-control" name="description" rows="3" maxlength="1000">{{ old('description', $category->description) }}</textarea>
                </label>
                <div class="amenity-field amenity-field-wide">
                    <span>Category icon</span>
                    <x-amenity-icon-picker name="icon" :value="old('icon', $category->icon)" :icons="$icons" />
                    @error('icon')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>
        </section>

        <section class="amenity-form-panel">
            <div class="amenity-form-grid amenity-form-grid-compact">
                <label class="amenity-field">
                    <span>Status <b>*</b></span>
                    <select class="form-select" name="status" required>
                        <option value="active" @selected(old('status', $category->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $category->status) === 'inactive')>Inactive</option>
                    </select>
                </label>
                <label class="amenity-field">
                    <span>Sort order</span>
                    <input class="form-control" type="number" name="sort_order" min="0" max="100000" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                </label>
            </div>
        </section>

        <div class="amenity-form-actions">
            <a class="btn btn-light" href="{{ route('admin.amenity-categories.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create category' }}</button>
        </div>
    </form>
@endsection
