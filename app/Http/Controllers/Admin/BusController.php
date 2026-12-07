<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBusRequest;
use App\Http\Requests\UpdateBusRequest;
use App\Models\Amenity;
use App\Models\Bus;
use App\Models\User;
use App\Services\AmenityAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BusController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(config('buses.statuses')))],
            'bus_type' => ['nullable', Rule::in(array_keys(config('buses.types')))],
            'category' => ['nullable', Rule::in(array_keys(config('buses.categories')))],
            'sort' => ['nullable', Rule::in(['bus_name', 'registration_number', 'bus_type', 'total_seats', 'total_berths', 'status', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $buses = Bus::query()
            ->with(['images', 'primaryDriver', 'secondaryDriver', 'conductor'])
            ->withCount(['images', 'seatLayouts'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('bus_name', 'like', '%'.$search.'%')
                        ->orWhere('registration_number', 'like', '%'.$search.'%')
                        ->orWhere('operator_name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['bus_type'] ?? null, fn (Builder $query, string $type) => $query->where('bus_type', $type))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereJsonContains('categories', $category))
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.buses.index', [
            'buses' => $buses,
            'filters' => $filters,
            'statuses' => config('buses.statuses'),
            'types' => config('buses.types'),
            'categories' => config('buses.categories'),
        ]);
    }

    public function create(): View
    {
        return view('admin.buses.form', [
            'bus' => new Bus([
                'status' => 'inactive',
                'bus_type' => 'seater',
                'categories' => ['non_ac'],
                'total_decks' => 1,
                'number_of_rows' => 10,
                'number_of_columns' => 4,
            ]),
            'drivers' => $this->driverOptions(),
            'conductors' => $this->staffOptions('conductor'),
            'amenities' => $this->amenityOptions(),
            'selectedAmenityIds' => [],
            'types' => config('buses.types'),
            'categories' => config('buses.categories'),
            'statuses' => config('buses.statuses'),
            'fuelTypes' => config('buses.fuel_types'),
            'isEditing' => false,
        ]);
    }

    public function store(StoreBusRequest $request, AmenityAssignmentService $amenityAssignments): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        try {
            $bus = DB::transaction(function () use ($validated, $amenityAssignments, &$storedPaths): Bus {
                $bus = Bus::query()->create(Arr::only($validated, $this->busAttributes()));
                $amenityAssignments->sync($bus->amenities(), $validated['amenity_ids'] ?? [], 'bus');
                $this->storeGalleryImages($bus, $validated['gallery_images'] ?? [], $storedPaths);

                if (($validated['main_image'] ?? null) instanceof UploadedFile) {
                    $bus->update(['main_image' => $this->storeImage($validated['main_image'], $storedPaths)]);
                }

                return $bus;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        return redirect()->route('admin.buses.show', $bus)
            ->with('success', 'Bus created. Add its permanent seat layout when you are ready.');
    }

    public function show(Bus $bus): View
    {
        $bus->load(['images', 'amenities.category', 'primaryDriver', 'secondaryDriver', 'conductor', 'seatLayouts']);

        return view('admin.buses.show', compact('bus'));
    }

    public function edit(Bus $bus): View
    {
        $bus->load(['images', 'amenities.category']);

        return view('admin.buses.form', [
            'bus' => $bus,
            'drivers' => $this->driverOptions(),
            'conductors' => $this->staffOptions('conductor'),
            'amenities' => $this->amenityOptions($bus),
            'selectedAmenityIds' => $bus->amenities->modelKeys(),
            'types' => config('buses.types'),
            'categories' => config('buses.categories'),
            'statuses' => config('buses.statuses'),
            'fuelTypes' => config('buses.fuel_types'),
            'isEditing' => true,
        ]);
    }

    public function update(UpdateBusRequest $request, Bus $bus, AmenityAssignmentService $amenityAssignments): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];
        $deletedPaths = [];

        try {
            DB::transaction(function () use ($bus, $validated, $amenityAssignments, &$storedPaths, &$deletedPaths): void {
                $attributes = Arr::only($validated, $this->busAttributes());

                if (($validated['main_image'] ?? null) instanceof UploadedFile) {
                    if ($bus->main_image !== null) {
                        $deletedPaths[] = $bus->main_image;
                    }

                    $attributes['main_image'] = $this->storeImage($validated['main_image'], $storedPaths);
                }

                $bus->update($attributes);

                if (! empty($validated['remove_images'])) {
                    $images = $bus->images()->whereIn('id', $validated['remove_images'])->get();

                    $deletedPaths = array_merge($deletedPaths, $images->pluck('image_path')->all());
                    $bus->images()->whereIn('id', $images->modelKeys())->delete();
                }

                $amenityAssignments->sync($bus->amenities(), $validated['amenity_ids'] ?? [], 'bus');
                $this->storeGalleryImages($bus, $validated['gallery_images'] ?? [], $storedPaths);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('public')->delete($deletedPaths);

        return redirect()->route('admin.buses.show', $bus)
            ->with('success', 'Bus details updated.');
    }

    public function updateStatus(Request $request, Bus $bus): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('buses.statuses')))],
        ]);

        $bus->update(['status' => $validated['status']]);

        return back()->with('success', 'Bus status updated.');
    }

    public function destroy(Bus $bus): RedirectResponse
    {
        $imagePaths = array_filter([
            $bus->main_image,
            ...$bus->images()->pluck('image_path')->all(),
        ]);

        DB::transaction(fn () => $bus->delete());
        Storage::disk('public')->delete($imagePaths);

        return redirect()->route('admin.buses.index')->with('success', 'Bus deleted.');
    }

    /**
     * @return Collection<int, Amenity>
     */
    private function amenityOptions(?Bus $bus = null): Collection
    {
        $assignedAmenityIds = $bus?->amenities()->pluck('amenities.id')->all() ?? [];

        return Amenity::query()
            ->whereHas('modules', fn (Builder $query) => $query->where('module_key', 'bus'))
            ->where(function (Builder $query) use ($assignedAmenityIds): void {
                $query->where('status', 'active')
                    ->orWhereIn('id', $assignedAmenityIds);
            })
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $storedPaths
     */
    private function storeGalleryImages(Bus $bus, array $images, array &$storedPaths): void
    {
        foreach ($images as $image) {
            $bus->images()->create([
                'image_path' => $this->storeImage($image, $storedPaths),
            ]);
        }
    }

    /**
     * @param  list<string>  $storedPaths
     */
    private function storeImage(UploadedFile $image, array &$storedPaths): string
    {
        $path = $image->storePublicly('buses', 'public');

        if ($path === false) {
            throw new RuntimeException('The bus image could not be stored. Check the configured public filesystem disk.');
        }

        $storedPaths[] = $path;

        return $path;
    }

    /**
     * @return list<string>
     */
    private function busAttributes(): array
    {
        return [
            'bus_name',
            'registration_number',
            'operator_name',
            'bus_model',
            'manufacturer',
            'manufacturing_year',
            'bus_type',
            'categories',
            'description',
            'total_seats',
            'total_berths',
            'total_decks',
            'number_of_rows',
            'number_of_columns',
            'fuel_type',
            'primary_driver_id',
            'secondary_driver_id',
            'conductor_id',
            'status',
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function staffOptions(string $roleSlug): Collection
    {
        return User::query()
            ->whereHas('role', fn (Builder $query) => $query->where('slug', $roleSlug))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function driverOptions(): Collection
    {
        return User::query()->whereHas('driver', fn (Builder $query) => $query->where('drivers.status', 'active'))
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'driver')->where('is_active', true))
            ->with('driver')->orderBy('name')->get(['id', 'name', 'email']);
    }
}
