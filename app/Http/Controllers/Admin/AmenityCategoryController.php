<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAmenityCategoryRequest;
use App\Models\AmenityCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AmenityCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.amenity-categories.index', [
            'categories' => AmenityCategory::query()
                ->withCount('amenities')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(15),
            'icons' => config('amenities.icons'),
        ]);
    }

    public function create(): View
    {
        return view('admin.amenity-categories.form', [
            'category' => new AmenityCategory(['status' => 'active', 'sort_order' => 0]),
            'icons' => config('amenities.icons'),
            'isEditing' => false,
        ]);
    }

    public function store(StoreAmenityCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? $validated['name']);
        $category = AmenityCategory::query()->create($validated);

        return redirect()->route('admin.amenity-categories.index')->with('success', 'Amenity category created.');
    }

    public function edit(AmenityCategory $amenity_category): View
    {
        return view('admin.amenity-categories.form', [
            'category' => $amenity_category,
            'icons' => config('amenities.icons'),
            'isEditing' => true,
        ]);
    }

    public function update(StoreAmenityCategoryRequest $request, AmenityCategory $amenity_category): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? $validated['name'], $amenity_category);
        $amenity_category->update($validated);

        return redirect()->route('admin.amenity-categories.index')->with('success', 'Amenity category updated.');
    }

    public function updateStatus(Request $request, AmenityCategory $amenity_category): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $amenity_category->update($validated);

        return back()->with('success', 'Amenity category status updated.');
    }

    public function destroy(AmenityCategory $amenity_category): RedirectResponse
    {
        DB::transaction(function () use ($amenity_category): void {
            $lockedCategory = AmenityCategory::query()->lockForUpdate()->findOrFail($amenity_category->id);

            if ($lockedCategory->amenities()->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'This category still contains amenities and cannot be deleted.',
                ]);
            }

            $lockedCategory->delete();
        });

        return redirect()->route('admin.amenity-categories.index')->with('success', 'Amenity category deleted.');
    }

    private function uniqueSlug(string $value, ?AmenityCategory $ignore = null): string
    {
        $baseSlug = Str::slug($value) ?: 'category';
        $slug = $baseSlug;
        $suffix = 1;

        while (AmenityCategory::query()
            ->where('slug', $slug)
            ->when($ignore !== null, fn (Builder $query) => $query->whereKeyNot($ignore->id))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
