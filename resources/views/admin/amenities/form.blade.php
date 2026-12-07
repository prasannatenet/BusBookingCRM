@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Amenity' : 'Add Amenity')
@section('page-title', $isEditing ? 'Edit Amenity' : 'Add Amenity')

@section('content')
    <div class="amenity-page-heading">
        <div>
            <span class="module-eyebrow">GLOBAL CATALOG</span>
            <h2>{{ $isEditing ? 'Edit amenity' : 'Create amenity' }}</h2>
            <p>Define one amenity and choose which registered modules may use it.</p>
        </div>
        <a class="btn btn-light" href="{{ route('admin.amenities.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to amenities</a>
    </div>

    <form class="amenity-form" method="POST" action="{{ $isEditing ? route('admin.amenities.update', $amenity) : route('admin.amenities.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($isEditing) @method('PUT') @endif

        <section class="amenity-form-panel">
            <h3>Basic information</h3>
            <div class="amenity-form-grid">
                <label class="amenity-field">
                    <span>Amenity name <b>*</b></span>
                    <input class="form-control" name="name" value="{{ old('name', $amenity->name) }}" maxlength="120" required data-slug-source>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="amenity-field">
                    <span>Slug</span>
                    <input class="form-control" name="slug" value="{{ old('slug', $amenity->slug) }}" maxlength="140" data-slug-target>
                    @error('slug')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="amenity-field amenity-field-wide">
                    <span>Description</span>
                    <textarea class="form-control" name="description" rows="3" maxlength="2000">{{ old('description', $amenity->description) }}</textarea>
                    @error('description')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        <section class="amenity-form-panel">
            <h3>Icon and image</h3>
            <p class="amenity-form-help">Choose a Bootstrap icon or upload a raster image or sanitized SVG.</p>
            <x-amenity-icon-picker name="icon" :value="old('icon', $amenity->icon)" :icons="$icons" />
            @error('icon')<small class="field-error">{{ $message }}</small>@enderror
            <label class="amenity-field amenity-upload-field">
                <span>Amenity image or custom SVG</span>
                <input class="form-control" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.svg,image/jpeg,image/png,image/webp,image/svg+xml" data-amenity-image-input>
                <small>JPEG, PNG, WebP or SVG. Maximum size: 2 MB. SVG files are sanitized before storage.</small>
                @error('image')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            @if ($amenity->image)
                <div class="amenity-current-image">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($amenity->image) }}" alt="Current amenity image">
                    <label><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Remove current image</label>
                </div>
            @endif
            <div class="amenity-upload-preview" data-amenity-upload-preview hidden>
                <img src="" alt="Selected image preview" data-amenity-preview-image>
                <span data-amenity-preview-name></span>
            </div>
        </section>

        <section class="amenity-form-panel">
            <h3>Applicable modules <b>*</b></h3>
            <p class="amenity-form-help">The amenity will only appear in forms for the selected module types.</p>
            <div class="amenity-module-picker">
                @foreach ($modules as $moduleKey => $label)
                    <label>
                        <input type="checkbox" name="modules[]" value="{{ $moduleKey }}" @checked(in_array($moduleKey, old('modules', $selectedModules), true))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('modules')<small class="field-error">{{ $message }}</small>@enderror
            @error('modules.*')<small class="field-error">{{ $message }}</small>@enderror
        </section>

        <section class="amenity-form-panel">
            <h3>Publication</h3>
            <div class="amenity-form-grid amenity-form-grid-compact">
                <label class="amenity-field">
                    <span>Status <b>*</b></span>
                    <select class="form-select" name="status" required>
                        <option value="active" @selected(old('status', $amenity->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $amenity->status) === 'inactive')>Inactive</option>
                    </select>
                </label>
                <label class="amenity-field">
                    <span>Sort order</span>
                    <input class="form-control" type="number" name="sort_order" min="0" max="100000" value="{{ old('sort_order', $amenity->sort_order ?? 0) }}">
                </label>
            </div>
        </section>

        <div class="amenity-form-actions">
            <a class="btn btn-light" href="{{ route('admin.amenities.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create amenity' }}</button>
        </div>
    </form>
@endsection
