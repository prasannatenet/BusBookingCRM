<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAmenityRequest;
use App\Models\Amenity;
use App\Models\AmenityCategory;
use App\Services\AmenityImageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AmenityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:amenity_categories,id'],
            'module' => ['nullable', 'string', Rule::in(array_keys(config('amenities.modules')))],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'sort' => ['nullable', Rule::in(['name', 'status', 'sort_order', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $amenities = Amenity::query()
            ->with(['category', 'modules'])
            ->withCount('assignments')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['module'] ?? null, fn (Builder $query, string $module) => $query->whereHas('modules', fn (Builder $modules) => $modules->where('module_key', $module)))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy($filters['sort'] ?? 'sort_order', $filters['direction'] ?? 'asc')
            ->orderBy('name')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.amenities.index', [
            'amenities' => $amenities,
            'filters' => $filters,
            'categories' => AmenityCategory::query()->orderBy('name')->get(),
            'modules' => config('amenities.modules'),
            'statistics' => [
                'total' => Amenity::query()->count(),
                'active' => Amenity::query()->where('status', 'active')->count(),
                'inactive' => Amenity::query()->where('status', 'inactive')->count(),
                'categories' => AmenityCategory::query()->count(),
                'assignments' => DB::table('amenity_assignments')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.amenities.form', [
            'amenity' => new Amenity(['status' => 'active', 'sort_order' => 0]),
            'modules' => config('amenities.modules'),
            'icons' => config('amenities.icons'),
            'selectedModules' => [],
            'isEditing' => false,
        ]);
    }

    public function store(StoreAmenityRequest $request, AmenityImageService $imageService): RedirectResponse
    {
        $validated = $request->validated();
        $upload = $validated['image'] ?? null;
        $moduleKeys = $validated['modules'];
        unset($validated['image'], $validated['modules'], $validated['remove_image']);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? $validated['name']);
        $storedImage = null;

        try {
            if ($upload instanceof UploadedFile) {
                $storedImage = $imageService->store($upload);
                $validated['image'] = $storedImage;
            }

            $amenity = DB::transaction(function () use ($validated, $moduleKeys): Amenity {
                $amenity = Amenity::query()->create($validated);
                $amenity->modules()->createMany(
                    array_map(fn (string $moduleKey): array => ['module_key' => $moduleKey], $moduleKeys),
                );

                return $amenity;
            });
        } catch (Throwable $exception) {
            if ($storedImage !== null) {
                Storage::disk('public')->delete($storedImage);
            }

            throw $exception;
        }

        return redirect()->route('admin.amenities.show', $amenity)->with('success', 'Amenity created.');
    }

    public function show(Amenity $amenity): View
    {
        $amenity->load(['category', 'modules', 'assignments']);

        return view('admin.amenities.show', [
            'amenity' => $amenity,
            'modules' => config('amenities.modules'),
        ]);
    }

    public function edit(Amenity $amenity): View
    {
        $amenity->load(['modules']);

        return view('admin.amenities.form', [
            'amenity' => $amenity,
            'modules' => config('amenities.modules'),
            'icons' => config('amenities.icons'),
            'selectedModules' => $amenity->modules->pluck('module_key')->all(),
            'isEditing' => true,
        ]);
    }

    public function update(StoreAmenityRequest $request, Amenity $amenity, AmenityImageService $imageService): RedirectResponse
    {
        $validated = $request->validated();
        $upload = $validated['image'] ?? null;
        $moduleKeys = $validated['modules'];
        $removeImage = (bool) ($validated['remove_image'] ?? false);
        unset($validated['image'], $validated['modules'], $validated['remove_image']);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? $validated['name'], $amenity);
        $oldImage = $amenity->image;
        $storedImage = null;

        try {
            if ($upload instanceof UploadedFile) {
                $storedImage = $imageService->store($upload);
                $validated['image'] = $storedImage;
            } elseif ($removeImage) {
                $validated['image'] = null;
            }

            DB::transaction(function () use ($amenity, $validated, $moduleKeys): void {
                $amenity->update($validated);
                $amenity->modules()->delete();
                $amenity->modules()->createMany(
                    array_map(fn (string $moduleKey): array => ['module_key' => $moduleKey], $moduleKeys),
                );
            });
        } catch (Throwable $exception) {
            if ($storedImage !== null) {
                Storage::disk('public')->delete($storedImage);
            }

            throw $exception;
        }

        if ($oldImage !== null && ($storedImage !== null || $removeImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.amenities.show', $amenity)->with('success', 'Amenity updated.');
    }

    public function updateStatus(Request $request, Amenity $amenity): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $amenity->update($validated);

        return back()->with('success', 'Amenity status updated.');
    }

    public function destroy(Amenity $amenity): RedirectResponse
    {
        $image = DB::transaction(function () use ($amenity): ?string {
            $lockedAmenity = Amenity::query()->lockForUpdate()->findOrFail($amenity->id);

            if ($lockedAmenity->assignments()->exists()) {
                throw ValidationException::withMessages([
                    'amenity' => 'This amenity is assigned to records and cannot be deleted. Deactivate it instead.',
                ]);
            }

            $image = $lockedAmenity->image;
            $lockedAmenity->delete();

            return $image;
        });

        if ($image !== null) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('admin.amenities.index')->with('success', 'Amenity deleted.');
    }

    private function uniqueSlug(string $value, ?Amenity $ignore = null): string
    {
        $baseSlug = Str::slug($value) ?: 'amenity';
        $slug = $baseSlug;
        $suffix = 1;

        while (Amenity::query()
            ->where('slug', $slug)
            ->when($ignore !== null, fn (Builder $query) => $query->whereKeyNot($ignore->id))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
