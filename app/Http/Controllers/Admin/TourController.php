<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTourRequest;
use App\Models\Amenity;
use App\Models\BookingPassenger;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\DriverAssignmentHistory;
use App\Models\SeatLock;
use App\Models\Tour;
use App\Models\TourSeatInventory;
use App\Models\User;
use App\Services\AmenityAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TourController extends Controller
{
    private const CATEGORIES = [
        'regular_service' => 'Regular Service',
        'express_service' => 'Express Service',
        'special_tour' => 'Special Tour',
        'seasonal_tour' => 'Seasonal Tour',
        'devotional_tour' => 'Devotional Tour',
        'charter_service' => 'Charter Service',
    ];

    private const JOURNEY_TYPES = [
        'one_way' => 'One Way',
        'round_trip' => 'Round Trip',
    ];

    private const STATUSES = [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'published' => 'Published',
        'boarding' => 'Boarding',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'delayed' => 'Delayed',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'bus_id' => ['nullable', 'integer', 'exists:buses,id'],
            'source' => ['nullable', 'string', 'max:160'],
            'destination' => ['nullable', 'string', 'max:160'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'sort' => ['nullable', Rule::in(['tour_name', 'tour_code', 'journey_date', 'departure_time', 'status', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        if ($request->routeIs('admin.tours.upcoming') && ! isset($filters['date_from'])) {
            $filters['date_from'] = now()->toDateString();
        }

        $tours = Tour::query()
            ->with(['bus', 'primaryDriver', 'secondaryDriver', 'conductor'])
            ->withCount([
                'seatInventories',
                'seatInventories as available_seats_count' => fn (Builder $query) => $query->where('availability_status', 'available'),
                'seatInventories as booked_seats_count' => fn (Builder $query) => $query->where('availability_status', 'booked'),
            ])
            ->when(($filters['status'] ?? null) !== 'cancelled', fn (Builder $query) => $query->where('status', '!=', 'cancelled'))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('tour_name', 'like', '%'.$search.'%')
                        ->orWhere('tour_code', 'like', '%'.$search.'%')
                        ->orWhere('source', 'like', '%'.$search.'%')
                        ->orWhere('destination', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['bus_id'] ?? null, fn (Builder $query, int $busId) => $query->where('bus_id', $busId))
            ->when($filters['source'] ?? null, fn (Builder $query, string $source) => $query->where('source', 'like', '%'.$source.'%'))
            ->when($filters['destination'] ?? null, fn (Builder $query, string $destination) => $query->where('destination', 'like', '%'.$destination.'%'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('journey_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('journey_date', '<=', $date))
            ->orderBy($filters['sort'] ?? 'journey_date', $filters['direction'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tours.index', [
            'tours' => $tours,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'buses' => Bus::query()->orderBy('bus_name')->get(['id', 'bus_name', 'registration_number']),
        ]);
    }

    public function create(): View
    {
        return view('admin.tours.form', [
            'tour' => new Tour(['status' => 'draft', 'journey_type' => 'one_way', 'category' => 'regular_service', 'online_payment_percentage' => 20]),
            'isEditing' => false,
            'categories' => self::CATEGORIES,
            'journeyTypes' => self::JOURNEY_TYPES,
            'statuses' => ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published'],
            'buses' => Bus::query()->availableForTours()->with(['amenities', 'seatLayouts'])->orderBy('bus_name')->get(),
            'amenities' => Amenity::query()->availableForModule('tour')->with('category')->orderBy('category_id')->orderBy('sort_order')->orderBy('name')->get(),
            'selectedAmenityIds' => [],
            'drivers' => $this->driverOptions(),
            'conductors' => $this->staffOptions('conductor'),
            'tourCode' => $this->generateTourCode(),
        ]);
    }

    public function store(StoreTourRequest $request, AmenityAssignmentService $amenityAssignments): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        try {
            $tour = DB::transaction(function () use ($validated, $amenityAssignments, &$storedPaths): Tour {
                $this->assertAssignmentsAvailable($validated);
                $bus = Bus::query()->lockForUpdate()->findOrFail($validated['bus_id']);
                if ($bus->status !== 'active') {
                    throw ValidationException::withMessages(['bus_id' => 'Only active buses can be assigned to a tour.']);
                }

                $tour = Tour::query()->create($this->tourAttributes($validated));
                $this->recordDriverAssignments($tour, null, $validated, request()->user()?->id);
                $amenityAssignments->sync($tour->amenities(), $validated['amenity_ids'] ?? [], 'tour');
                $this->storeTourImages($tour, $validated, $storedPaths);
                $this->syncStops($tour, $validated);
                $this->syncPricingRules($tour, $validated);
                $this->generateSeatInventory($tour, $bus);

                return $tour;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        return redirect()->route('admin.tours.show', $tour)
            ->with('success', $tour->status === 'published' ? 'Tour published successfully.' : 'Tour saved successfully.');
    }

    public function show(Tour $tour): View
    {
        $tour->load(['images', 'amenities.category', 'bus.amenities.category', 'bus.seatLayouts', 'primaryDriver', 'secondaryDriver', 'conductor', 'stops', 'pricingRules', 'seatInventories']);
        $seatFares = $tour->seatInventories
            ->groupBy(fn (TourSeatInventory $seat): string => implode('|', [
                in_array($seat->seat_type, ['sleeper_berth', 'semi_sleeper'], true) ? 'Sleeper' : 'Seat',
                (string) $seat->price,
            ]))
            ->map(function ($seats) use ($tour): array {
                $seat = $seats->first();
                $seatPrice = (float) $seat->price;

                return [
                    'type' => in_array($seat->seat_type, ['sleeper_berth', 'semi_sleeper'], true) ? 'Sleeper' : 'Seat',
                    'seat_price' => $seatPrice,
                    'total_fare' => round((float) $tour->base_price + $seatPrice, 2),
                ];
            });

        return view('admin.tours.show', [
            'tour' => $tour,
            'seatFares' => $seatFares,
            'categories' => self::CATEGORIES,
            'journeyTypes' => self::JOURNEY_TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function edit(Tour $tour): View
    {
        $tour->load(['images', 'stops', 'pricingRules', 'amenities']);

        return view('admin.tours.form', [
            'tour' => $tour,
            'isEditing' => true,
            'categories' => self::CATEGORIES,
            'journeyTypes' => self::JOURNEY_TYPES,
            'statuses' => ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published'],
            'buses' => Bus::query()->availableForTours()->with(['amenities', 'seatLayouts'])->orderBy('bus_name')->get(),
            'amenities' => Amenity::query()
                ->whereHas('modules', fn (Builder $query) => $query->where('module_key', 'tour'))
                ->where(function (Builder $query) use ($tour): void {
                    $query->where('status', 'active')
                        ->orWhereIn('id', $tour->amenities->modelKeys());
                })
                ->with('category')
                ->orderBy('category_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'selectedAmenityIds' => $tour->amenities->modelKeys(),
            'drivers' => $this->driverOptions(),
            'conductors' => $this->staffOptions('conductor'),
            'tourCode' => $tour->tour_code,
        ]);
    }

    public function update(StoreTourRequest $request, Tour $tour, AmenityAssignmentService $amenityAssignments): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];
        $deletedPaths = [];

        try {
            $tour = DB::transaction(function () use ($validated, $tour, $amenityAssignments, &$storedPaths, &$deletedPaths): Tour {
                $tour = Tour::query()->lockForUpdate()->findOrFail($tour->id);
                $this->assertAssignmentsAvailable($validated, $tour);
                $this->assertGalleryImageLimit(
                    $tour,
                    $validated['gallery_images'] ?? [],
                    $validated['remove_images'] ?? [],
                );
                $previousAssignments = [
                    'primary_driver_id' => $tour->primary_driver_id,
                    'secondary_driver_id' => $tour->secondary_driver_id,
                ];

                $busChanged = (int) $validated['bus_id'] !== (int) $tour->bus_id;
                if ($busChanged
                    && $tour->seatInventories()->whereIn('availability_status', ['booked', 'reserved'])->exists()) {
                    throw ValidationException::withMessages(['bus_id' => 'The bus cannot be changed after bookings or reservations exist.']);
                }

                $bus = Bus::query()->lockForUpdate()->findOrFail($validated['bus_id']);
                if ($bus->status !== 'active') {
                    throw ValidationException::withMessages(['bus_id' => 'Only active buses can be assigned to a tour.']);
                }

                $attributes = $this->tourAttributes($validated);
                if (($validated['main_image'] ?? null) instanceof UploadedFile) {
                    if ($tour->main_image !== null) {
                        $deletedPaths[] = $tour->main_image;
                    }

                    $attributes['main_image'] = $this->storeImage($validated['main_image'], $storedPaths);
                } elseif (! empty($validated['remove_main_image'])) {
                    if ($tour->main_image !== null) {
                        $deletedPaths[] = $tour->main_image;
                    }

                    $attributes['main_image'] = null;
                }

                $tour->update($attributes);
                $this->recordDriverAssignments($tour, $previousAssignments, $validated, request()->user()?->id);

                if (! empty($validated['remove_images'])) {
                    $images = $tour->images()->whereKey($validated['remove_images'])->get();
                    $deletedPaths = array_merge($deletedPaths, $images->pluck('image_path')->all());
                    $tour->images()->whereKey($images->modelKeys())->delete();
                }

                $amenityAssignments->sync($tour->amenities(), $validated['amenity_ids'] ?? [], 'tour');
                $this->storeGalleryImages($tour, $validated['gallery_images'] ?? [], $storedPaths);
                $tour->stops()->delete();
                $this->syncStops($tour, $validated);
                $tour->pricingRules()->delete();
                $this->syncPricingRules($tour, $validated);

                if ($busChanged) {
                    $tour->seatInventories()->delete();
                    $this->generateSeatInventory($tour, $bus);
                } elseif (! $tour->seatInventories()->exists()) {
                    $this->generateSeatInventory($tour, $bus);
                } else {
                    $this->syncAvailableSeatPrices($tour);
                }

                return $tour->fresh();
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('public')->delete($deletedPaths);

        return redirect()->route('admin.tours.show', $tour)->with('success', 'Tour updated successfully.');
    }

    public function duplicate(Tour $tour, AmenityAssignmentService $amenityAssignments): RedirectResponse
    {
        $storedPaths = [];

        try {
            $newTour = DB::transaction(function () use ($tour, $amenityAssignments, &$storedPaths): Tour {
                $copy = $tour->replicate(['main_image', 'published_at', 'created_at', 'updated_at']);
                $copy->tour_code = $this->generateTourCode();
                $copy->journey_date = Carbon::parse($tour->journey_date)->addDay()->toDateString();
                $copy->departure_date = Carbon::parse($tour->departure_date)->addDay()->toDateString();
                $copy->arrival_date = Carbon::parse($tour->arrival_date)->addDay()->toDateString();
                $copy->status = 'draft';
                $copy->published_at = null;
                $copy->save();

                if ($tour->main_image !== null) {
                    $copy->update(['main_image' => $this->copyImage($tour->main_image, $storedPaths)]);
                }

                foreach ($tour->images as $image) {
                    $copy->images()->create([
                        'image_path' => $this->copyImage($image->image_path, $storedPaths),
                    ]);
                }

                $stopIdMap = [];
                foreach ($tour->stops as $stop) {
                    $copyStop = $stop->replicate(['tour_id', 'id', 'created_at', 'updated_at']);
                    $copyStop->tour_id = $copy->id;
                    $copyStop->save();
                    $stopIdMap[$stop->id] = $copyStop->id;
                }

                foreach ($tour->pricingRules as $rule) {
                    $copyRule = $rule->replicate(['tour_id', 'id', 'created_at', 'updated_at']);
                    $copyRule->tour_id = $copy->id;
                    $copyRule->boarding_stop_id = $rule->boarding_stop_id !== null
                        ? ($stopIdMap[$rule->boarding_stop_id] ?? null)
                        : null;
                    $copyRule->dropping_stop_id = $rule->dropping_stop_id !== null
                        ? ($stopIdMap[$rule->dropping_stop_id] ?? null)
                        : null;
                    $copyRule->save();
                }

                $this->generateSeatInventory($copy, $tour->bus);
                $activeAmenityIds = $tour->amenities()
                    ->where('amenities.status', 'active')
                    ->pluck('amenities.id')
                    ->all();
                $amenityAssignments->sync($copy->amenities(), $activeAmenityIds, 'tour');

                return $copy;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        return redirect()->route('admin.tours.edit', $newTour)
            ->with('success', 'Tour duplicated as a draft. Review and set the new journey date.');
    }

    public function destroy(Tour $tour): RedirectResponse
    {
        if ($tour->seatInventories()->whereIn('availability_status', ['booked', 'reserved'])->exists()) {
            return back()->withErrors(['tour' => 'Tours with bookings or reservations cannot be deleted.']);
        }

        $imagePaths = array_filter([
            $tour->main_image,
            ...$tour->images()->pluck('image_path')->all(),
        ]);

        DB::transaction(fn () => $tour->delete());
        Storage::disk('public')->delete($imagePaths);

        return redirect()->route('admin.tours.index')->with('success', 'Tour deleted.');
    }

    public function updateStatus(Request $request, Tour $tour): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ]);

        $allowed = [
            'draft' => ['scheduled', 'cancelled'],
            'scheduled' => ['published', 'cancelled'],
            'published' => ['boarding', 'cancelled', 'delayed'],
            'boarding' => ['in_progress', 'delayed', 'cancelled'],
            'in_progress' => ['completed', 'delayed'],
            'delayed' => ['boarding', 'in_progress', 'completed', 'cancelled'],
            'completed' => [],
            'cancelled' => [],
        ];

        if (! in_array($validated['status'], $allowed[$tour->status] ?? [], true)) {
            return back()->withErrors(['status' => 'This tour status transition is not allowed.']);
        }

        $attributes = ['status' => $validated['status']];
        if ($validated['status'] === 'published') {
            $attributes['published_at'] = now();
        }
        $tour->update($attributes);

        return back()->with('success', 'Tour status updated.');
    }

    public function seats(Tour $tour): View
    {
        $tour->load(['bus', 'seatInventories']);

        return view('admin.tours.seats', ['tour' => $tour]);
    }

    public function updateSeat(Request $request, Tour $tour, TourSeatInventory $seat): RedirectResponse
    {
        abort_unless($seat->tour_id === $tour->id, 404);
        $validated = $request->validate([
            'availability_status' => ['required', Rule::in(['available', 'temporarily_blocked', 'booked', 'admin_blocked', 'reserved'])],
        ]);

        if ($validated['availability_status'] !== $seat->availability_status
            && BookingPassenger::query()->where('tour_seat_inventory_id', $seat->id)->whereHas('booking', fn (Builder $query) => $query->whereIn('booking_status', ['awaiting_payment', 'confirmed', 'cancellation_requested']))->exists()) {
            return back()->withErrors(['availability_status' => 'This seat is attached to an active booking and cannot be changed here.']);
        }
        if ($validated['availability_status'] !== 'temporarily_blocked') {
            SeatLock::query()->where('tour_seat_inventory_id', $seat->id)->delete();
        }
        $seat->update($validated);

        return back()->with('success', 'Seat '.$seat->seat_number.' updated.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $storedPaths
     */
    private function storeTourImages(Tour $tour, array $validated, array &$storedPaths): void
    {
        if (($validated['main_image'] ?? null) instanceof UploadedFile) {
            $tour->update(['main_image' => $this->storeImage($validated['main_image'], $storedPaths)]);
        }

        $this->storeGalleryImages($tour, $validated['gallery_images'] ?? [], $storedPaths);
    }

    /**
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $storedPaths
     */
    private function storeGalleryImages(Tour $tour, array $images, array &$storedPaths): void
    {
        foreach ($images as $image) {
            $tour->images()->create([
                'image_path' => $this->storeImage($image, $storedPaths),
            ]);
        }
    }

    /**
     * @param  list<string>  $storedPaths
     */
    private function storeImage(UploadedFile $image, array &$storedPaths): string
    {
        $path = $image->storePublicly('tours', 'public');

        if ($path === false) {
            throw new RuntimeException('The tour image could not be stored. Check the configured public filesystem disk.');
        }

        $storedPaths[] = $path;

        return $path;
    }

    /**
     * @param  list<string>  $storedPaths
     */
    private function copyImage(string $existingPath, array &$storedPaths): string
    {
        $extension = pathinfo($existingPath, PATHINFO_EXTENSION);
        $path = 'tours/'.Str::uuid().($extension !== '' ? '.'.$extension : '');
        $storedPaths[] = $path;

        if (! Storage::disk('public')->copy($existingPath, $path)) {
            throw new RuntimeException('A tour image could not be copied while duplicating the tour.');
        }

        return $path;
    }

    /**
     * @param  list<UploadedFile>  $newImages
     * @param  list<int|string>  $removeImageIds
     */
    private function assertGalleryImageLimit(Tour $tour, array $newImages, array $removeImageIds): void
    {
        $remainingImages = $tour->images();
        if ($removeImageIds !== []) {
            $remainingImages->whereNotIn('id', $removeImageIds);
        }

        if ($remainingImages->count() + count($newImages) > 4) {
            throw ValidationException::withMessages([
                'gallery_images' => 'A tour can have at most four secondary images.',
            ]);
        }
    }

    private function tourAttributes(array $validated): array
    {
        return Arr::only($validated, [
            'tour_code', 'tour_name', 'description', 'category', 'journey_type', 'bus_id',
            'primary_driver_id', 'secondary_driver_id', 'conductor_id', 'journey_date',
            'departure_date', 'departure_time', 'arrival_date', 'arrival_time',
            'reporting_time', 'boarding_start_time', 'boarding_closing_time', 'source',
            'destination', 'distance_km', 'estimated_duration_minutes', 'base_price',
            'online_payment_percentage', 'status',
            'driver_instructions',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $previousAttributes
     * @param  array<string, mixed>  $validated
     */
    private function recordDriverAssignments(Tour $tour, ?array $previousAttributes, array $validated, ?int $adminId): void
    {
        foreach (['primary_driver_id', 'secondary_driver_id'] as $field) {
            $oldUserId = $previousAttributes[$field] ?? null;
            $newUserId = $validated[$field] ?? null;
            if ((string) $oldUserId === (string) $newUserId) {
                continue;
            }

            $oldDriverId = $oldUserId !== null ? Driver::query()->where('user_id', $oldUserId)->value('id') : null;
            $newDriverId = $newUserId !== null ? Driver::query()->where('user_id', $newUserId)->value('id') : null;
            if ($oldDriverId !== null || $newDriverId !== null) {
                DriverAssignmentHistory::query()->create([
                    'tour_id' => $tour->id, 'old_driver_id' => $oldDriverId, 'new_driver_id' => $newDriverId,
                    'changed_by' => $adminId, 'changed_at' => now(),
                ]);
            }
        }
    }

    private function syncStops(Tour $tour, array $validated): void
    {
        foreach (array_values($validated['stops'] ?? []) as $index => $stop) {
            $tour->stops()->create([
                'stop_name' => $stop['stop_name'],
                'stop_sequence' => $stop['stop_sequence'] ?? ($index + 1),
                'address' => $stop['address'] ?? null,
                'pickup_enabled' => (bool) ($stop['pickup_enabled'] ?? true),
                'drop_enabled' => (bool) ($stop['drop_enabled'] ?? true),
                'expected_arrival_at' => ! empty($stop['expected_arrival_time'])
                    ? Carbon::createFromFormat('Y-m-d H:i', $validated['departure_date'].' '.$stop['expected_arrival_time'])
                    : null,
                'expected_departure_at' => ! empty($stop['expected_departure_time'])
                    ? Carbon::createFromFormat('Y-m-d H:i', $validated['departure_date'].' '.$stop['expected_departure_time'])
                    : null,
                'boarding_instructions' => $stop['boarding_instructions'] ?? null,
                'boarding_contact_number' => $stop['boarding_contact_number'] ?? null,
            ]);
        }
    }

    private function syncPricingRules(Tour $tour, array $validated): void
    {
        $categoryPrices = [
            'seater' => $validated['seater_price'] ?? null,
            'sleeper' => $validated['sleeper_price'] ?? null,
            'semi_sleeper' => $validated['semi_sleeper_price'] ?? null,
            'upper_deck' => $validated['upper_deck_price'] ?? null,
            'lower_deck' => $validated['lower_deck_price'] ?? null,
            'ladies_seat' => $validated['ladies_seat_price'] ?? null,
            'individual_seat' => $validated['individual_seat_price'] ?? null,
            'child' => $validated['child_ticket_price'] ?? null,
        ];

        foreach ($categoryPrices as $category => $price) {
            if ($price !== null) {
                $tour->pricingRules()->create(['pricing_category' => $category, 'price' => $price]);
            }
        }

        foreach ($validated['pricing_rules'] ?? [] as $rule) {
            $tour->pricingRules()->create([
                'boarding_stop_id' => $rule['boarding_stop_id'] ?? null,
                'dropping_stop_id' => $rule['dropping_stop_id'] ?? null,
                'seat_type' => $rule['seat_type'] ?? null,
                'pricing_category' => $rule['pricing_category'] ?? null,
                'seat_number' => $rule['seat_number'] ?? null,
                'price' => $rule['price'],
            ]);
        }
    }

    private function generateSeatInventory(Tour $tour, Bus $bus): void
    {
        if ($tour->seatInventories()->exists()) {
            return;
        }

        $categoryPrices = $this->seatCategoryPrices($tour);
        $items = [];
        foreach ($bus->seatLayouts()->get() as $layout) {
            foreach (($layout->layout_data['seats'] ?? []) as $seat) {
                if (! empty($seat['seat_number'])) {
                    $items[] = $seat + ['deck_number' => $seat['deck_number'] ?? $layout->deck_number];
                }
            }
        }

        if ($items === []) {
            for ($seatIndex = 1; $seatIndex <= $bus->total_seats; $seatIndex++) {
                $items[] = [
                    'seat_number' => 'A'.$seatIndex,
                    'type' => 'regular_seat',
                    'deck_number' => 1,
                    'gender_restriction' => 'any',
                    'pricing_category' => 'standard',
                ];
            }
            for ($berthIndex = 1; $berthIndex <= $bus->total_berths; $berthIndex++) {
                $items[] = [
                    'seat_number' => 'B'.$berthIndex,
                    'type' => 'sleeper_berth',
                    'deck_number' => 1,
                    'gender_restriction' => 'any',
                    'pricing_category' => 'standard',
                ];
            }
        }

        foreach ($items as $item) {
            $tour->seatInventories()->create([
                'bus_id' => $bus->id,
                'seat_number' => strtoupper((string) $item['seat_number']),
                'seat_type' => $item['type'] ?? $item['seat_type'] ?? 'regular_seat',
                'deck_number' => (int) ($item['deck_number'] ?? 1),
                'layout_snapshot' => $item,
                'pricing_category' => $item['pricing_category'] ?? 'standard',
                'price' => $this->resolveSeatPrice($item, $categoryPrices, (float) $tour->base_price),
                'gender_restriction' => $item['gender_restriction'] ?? 'any',
                'availability_status' => 'available',
            ]);
        }

        $seatCount = collect($items)->where('type', '!=', 'sleeper_berth')->count();
        $berthCount = collect($items)->where('type', 'sleeper_berth')->count();
        $tour->update([
            'total_seats' => $seatCount,
            'total_berths' => $berthCount,
        ]);
    }

    private function seatCategoryPrices(Tour $tour): array
    {
        return $tour->pricingRules()
            ->whereNull('boarding_stop_id')
            ->whereNull('dropping_stop_id')
            ->whereNotNull('pricing_category')
            ->pluck('price', 'pricing_category')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, string>  $categoryPrices
     */
    private function resolveSeatPrice(array $item, array $categoryPrices, float $basePrice): float
    {
        $seatType = $item['type'] ?? $item['seat_type'] ?? 'regular_seat';
        $seatCategories = match ($seatType) {
            'sleeper_berth' => ['sleeper'],
            'semi_sleeper' => ['semi_sleeper'],
            'ladies_seat' => ['ladies_seat'],
            'regular_seat' => ['seater', 'individual_seat'],
            default => [],
        };
        $deckCategory = (int) ($item['deck_number'] ?? 1) > 1 ? 'upper_deck' : 'lower_deck';

        foreach ([...$seatCategories, $deckCategory] as $category) {
            if (array_key_exists($category, $categoryPrices)) {
                return (float) $categoryPrices[$category];
            }
        }

        if (isset($item['price']) && $item['price'] !== '' && is_numeric($item['price'])) {
            return (float) $item['price'];
        }

        return $basePrice;
    }

    private function syncAvailableSeatPrices(Tour $tour): void
    {
        $categoryPrices = $this->seatCategoryPrices($tour);
        $basePrice = (float) $tour->base_price;

        foreach ($tour->seatInventories()->where('availability_status', 'available')->get() as $seat) {
            $item = array_merge($seat->layout_snapshot ?? [], [
                'type' => $seat->seat_type,
                'deck_number' => $seat->deck_number,
                'seat_number' => $seat->seat_number,
            ]);

            $seat->update([
                'price' => $this->resolveSeatPrice($item, $categoryPrices, $basePrice),
            ]);
        }
    }

    private function assertAssignmentsAvailable(array $validated, ?Tour $ignore = null): void
    {
        $departure = Carbon::createFromFormat('Y-m-d H:i', $validated['departure_date'].' '.$validated['departure_time']);
        $arrival = Carbon::createFromFormat('Y-m-d H:i', $validated['arrival_date'].' '.$validated['arrival_time']);

        $tours = Tour::query()
            ->when($ignore !== null, fn (Builder $query) => $query->whereKeyNot($ignore->id))
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->lockForUpdate()
            ->get();

        foreach ($tours as $tour) {
            $existingDeparture = Carbon::parse($tour->departure_date->toDateString().' '.$tour->departure_time);
            $existingArrival = Carbon::parse($tour->arrival_date->toDateString().' '.$tour->arrival_time);
            if ($departure->lessThan($existingArrival) && $arrival->greaterThan($existingDeparture)) {
                if ((int) $tour->bus_id === (int) $validated['bus_id']) {
                    throw ValidationException::withMessages(['bus_id' => 'This bus is assigned to an overlapping tour.']);
                }
                if (! empty($validated['primary_driver_id']) && (int) $tour->primary_driver_id === (int) $validated['primary_driver_id']) {
                    throw ValidationException::withMessages(['primary_driver_id' => 'This driver is assigned to an overlapping tour.']);
                }
                if (! empty($validated['secondary_driver_id']) && ((int) $tour->primary_driver_id === (int) $validated['secondary_driver_id'] || (int) $tour->secondary_driver_id === (int) $validated['secondary_driver_id'])) {
                    throw ValidationException::withMessages(['secondary_driver_id' => 'This driver is assigned to an overlapping tour.']);
                }
                if (! empty($validated['conductor_id']) && (int) $tour->conductor_id === (int) $validated['conductor_id']) {
                    throw ValidationException::withMessages(['conductor_id' => 'This conductor is assigned to an overlapping tour.']);
                }
            }
        }

        foreach (['primary_driver_id', 'secondary_driver_id'] as $field) {
            if (empty($validated[$field])) {
                continue;
            }

            $driver = Driver::query()->where('user_id', $validated[$field])->where('status', 'active')->first();
            if ($driver === null) {
                throw ValidationException::withMessages([$field => 'Choose an active driver profile with a login account.']);
            }

            $conflict = DB::table('driver_availabilities')
                ->where('driver_id', $driver->id)
                ->where('availability_status', 'unavailable')
                ->where('start_datetime', '<', $arrival)
                ->where('end_datetime', '>', $departure)
                ->exists();
            if ($conflict) {
                throw ValidationException::withMessages([$field => 'This driver is marked unavailable during the tour.']);
            }
        }
    }

    private function generateTourCode(): string
    {
        do {
            $code = 'TR-'.random_int(100, 999).'-'.Str::upper(Str::random(4));
        } while (Tour::query()->where('tour_code', $code)->exists());

        return $code;
    }

    private function staffOptions(string $roleSlug)
    {
        return User::query()
            ->whereHas('role', fn (Builder $query) => $query->where('slug', $roleSlug))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function driverOptions()
    {
        return User::query()->whereHas('driver', fn (Builder $query) => $query->where('drivers.status', 'active'))
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'driver')->where('is_active', true))
            ->with('driver')->orderBy('name')->get(['id', 'name', 'email']);
    }
}
