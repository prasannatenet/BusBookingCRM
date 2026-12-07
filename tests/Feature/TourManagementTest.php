<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Bus;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_tour_with_a_primary_image_and_four_secondary_images(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $galleryImages = [];
        for ($index = 1; $index <= 4; $index++) {
            $galleryImages[] = UploadedFile::fake()->image('tour-gallery-'.$index.'.jpg');
        }

        $this->actingAs($admin)
            ->post(route('admin.tours.store'), $this->validTourData([
                'tour_code' => 'TR-TOUR-IMAGES',
                'bus_id' => $bus->id,
                'main_image' => UploadedFile::fake()->image('tour-primary.jpg'),
                'gallery_images' => $galleryImages,
            ]))
            ->assertRedirect();

        $tour = Tour::query()->where('tour_code', 'TR-TOUR-IMAGES')->firstOrFail();
        $this->assertNotNull($tour->main_image);
        $this->assertCount(4, $tour->images);
        Storage::disk('public')->assertExists($tour->main_image);
        foreach ($tour->images as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }

        $this->actingAs($admin)
            ->get(route('admin.tours.edit', $tour))
            ->assertOk()
            ->assertSeeText('Primary tour image')
            ->assertSeeText('Secondary tour images')
            ->assertSee('value="'.$tour->images->first()->id.'"', false);
    }

    public function test_tour_creation_rejects_more_than_four_secondary_images(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $galleryImages = [];
        for ($index = 1; $index <= 5; $index++) {
            $galleryImages[] = UploadedFile::fake()->image('tour-gallery-'.$index.'.jpg');
        }

        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), $this->validTourData([
                'bus_id' => $bus->id,
                'gallery_images' => $galleryImages,
            ]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors(['gallery_images']);

        $this->assertDatabaseCount('tours', 0);
    }

    public function test_tour_update_replaces_primary_image_and_replaces_removed_gallery_images(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $oldMainImage = 'tours/old-primary.jpg';
        Storage::disk('public')->put($oldMainImage, 'old primary');
        $tour = Tour::query()->create([
            'tour_code' => 'TR-TOUR-IMAGE-UPDATE',
            'tour_name' => 'Tour image update',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'main_image' => $oldMainImage,
            'status' => 'draft',
        ]);
        $existingImages = [];
        for ($index = 1; $index <= 4; $index++) {
            $path = 'tours/existing-'.$index.'.jpg';
            Storage::disk('public')->put($path, 'existing image');
            $existingImages[] = $tour->images()->create(['image_path' => $path]);
        }

        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'main_image' => UploadedFile::fake()->image('new-primary.jpg'),
                'remove_images' => [$existingImages[0]->id],
                'gallery_images' => [UploadedFile::fake()->image('new-secondary.jpg')],
            ]))
            ->assertRedirect(route('admin.tours.show', $tour));

        $updatedTour = $tour->fresh();
        $this->assertNotSame($oldMainImage, $updatedTour->main_image);
        $this->assertCount(4, $updatedTour->images);
        Storage::disk('public')->assertMissing($oldMainImage);
        Storage::disk('public')->assertMissing($existingImages[0]->image_path);
        Storage::disk('public')->assertExists($updatedTour->main_image);
        foreach ($updatedTour->images as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }
    }

    public function test_tour_update_can_remove_the_primary_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $imagePath = 'tours/removable-primary.jpg';
        Storage::disk('public')->put($imagePath, 'primary');
        $tour = Tour::query()->create([
            'tour_code' => 'TR-TOUR-REMOVE-IMAGE',
            'tour_name' => 'Tour image removal',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'main_image' => $imagePath,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'remove_main_image' => 1,
            ]))
            ->assertRedirect(route('admin.tours.show', $tour));

        $this->assertNull($tour->fresh()->main_image);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_tour_gallery_limit_counts_existing_images_before_accepting_uploads(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-TOUR-IMAGE-LIMIT',
            'tour_name' => 'Tour image limit',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
        ]);
        for ($index = 1; $index <= 4; $index++) {
            $tour->images()->create(['image_path' => 'tours/existing-'.$index.'.jpg']);
        }

        $this->actingAs($admin)
            ->from(route('admin.tours.edit', $tour))
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'gallery_images' => [UploadedFile::fake()->image('one-too-many.jpg')],
            ]))
            ->assertRedirect(route('admin.tours.edit', $tour))
            ->assertSessionHasErrors(['gallery_images']);

        $this->assertCount(4, $tour->fresh()->images);
    }

    public function test_tour_update_cannot_remove_another_tours_image(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $createTour = fn (string $code, string $name): Tour => Tour::query()->create([
            'tour_code' => $code,
            'tour_name' => $name,
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
        ]);
        $tour = $createTour('TR-IMAGE-OWNER', 'Image owner');
        $otherTour = $createTour('TR-OTHER-IMAGE-OWNER', 'Other image owner');
        $otherImage = $otherTour->images()->create(['image_path' => 'tours/other-tour.jpg']);

        $this->actingAs($admin)
            ->from(route('admin.tours.edit', $tour))
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'remove_images' => [$otherImage->id],
            ]))
            ->assertRedirect(route('admin.tours.edit', $tour))
            ->assertSessionHasErrors(['remove_images']);

        $this->assertModelExists($otherImage);
    }

    public function test_admin_can_create_a_tour_and_generate_independent_seat_inventory(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active', 'total_seats' => 2, 'total_berths' => 1]);
        $busAmenity = Amenity::query()->create(['name' => 'Bus Wi-Fi']);
        $busAmenity->modules()->create(['module_key' => 'bus']);
        $bus->amenities()->attach($busAmenity->id);
        $tourAmenity = Amenity::query()->create(['name' => 'Tour Guide']);
        $tourAmenity->modules()->create(['module_key' => 'tour']);
        $waterAmenity = Amenity::query()->create(['name' => 'Drinking water']);
        $waterAmenity->modules()->create(['module_key' => 'tour']);
        $this->actingAs($admin)
            ->get(route('admin.tours.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSeeText('Tour amenities')
            ->assertDontSeeText('Package inclusions')
            ->assertDontSee('name="package_inclusion_ids[]"', false)
            ->assertSee('name="amenity_ids[]"', false)
            ->assertSee('name="main_image"', false)
            ->assertSee('name="gallery_images[]"', false)
            ->assertSee('value="'.$tourAmenity->id.'"', false)
            ->assertSee('value="'.$waterAmenity->id.'"', false);
        $bus->seatLayouts()->create([
            'layout_name' => 'Main deck',
            'deck_number' => 1,
            'layout_data' => [
                'seats' => [
                    ['seat_number' => 'A1', 'type' => 'regular_seat', 'deck_number' => 1, 'gender_restriction' => 'any', 'pricing_category' => 'standard', 'price' => 1200],
                    ['seat_number' => 'A2', 'type' => 'ladies_seat', 'deck_number' => 1, 'gender_restriction' => 'ladies', 'pricing_category' => 'ladies'],
                    ['seat_number' => 'B1', 'type' => 'sleeper_berth', 'deck_number' => 1, 'gender_restriction' => 'any', 'pricing_category' => 'sleeper', 'price' => 900],
                ],
                'elements' => [],
            ],
        ]);

        $response = $this->actingAs($admin)->post(route('admin.tours.store'), $this->validTourData([
            'tour_code' => 'TR-TEST-1001',
            'bus_id' => $bus->id,
            'category' => 'devotional_tour',
            'sleeper_price' => 1500,
            'online_payment_percentage' => 25,
            'amenity_ids' => [$tourAmenity->id, $waterAmenity->id],
        ]));

        $tour = Tour::query()->where('tour_code', 'TR-TEST-1001')->firstOrFail();
        $response->assertRedirect(route('admin.tours.show', $tour));
        $this->assertModelExists($tour);
        $this->assertSame('devotional_tour', $tour->category);
        $this->assertSame('25.00', $tour->online_payment_percentage);
        $this->assertSame([$tourAmenity->id, $waterAmenity->id], $tour->amenities()->pluck('amenities.id')->all());
        $this->assertSame([$busAmenity->id], $tour->bus->amenities()->pluck('amenities.id')->all());
        $this->assertSame(175.0, $tour->onlinePaymentAmount(700.0));
        $this->actingAs($admin)
            ->get(route('admin.tours.show', $tour))
            ->assertOk()
            ->assertSee('Seat/Sleeper price')
            ->assertSeeText('Tour Guide')
            ->assertSeeText('Drinking water')
            ->assertSeeText('Tour amenities')
            ->assertDontSeeText('Package inclusions')
            ->assertSeeText('Bus Wi-Fi')
            ->assertSee('₹1,900.00');
        $this->get(route('admin.tours.edit', $tour))
            ->assertOk()
            ->assertSeeText('Tour amenities')
            ->assertSeeText('Tour Guide')
            ->assertSeeText('Drinking water')
            ->assertDontSeeText('Package inclusions')
            ->assertDontSee('name="package_inclusion_ids[]"', false)
            ->assertSeeText('Bus amenities')
            ->assertSeeText('Bus Wi-Fi');
        $this->assertDatabaseCount('tour_seat_inventories', 3);
        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'A1',
            'availability_status' => 'available',
        ]);
        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'A2',
            'gender_restriction' => 'ladies',
            'price' => 700,
        ]);
        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'A1',
            'price' => 1200,
        ]);
        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'B1',
            'price' => 1500,
        ]);
    }

    public function test_tour_index_hides_cancelled_tours_unless_cancelled_status_is_selected(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);

        foreach ([
            ['tour_code' => 'TR-LIST-ACTIVE', 'tour_name' => 'Active list tour', 'status' => 'scheduled'],
            ['tour_code' => 'TR-LIST-CANCELLED', 'tour_name' => 'Cancelled list tour', 'status' => 'cancelled'],
        ] as $tourData) {
            Tour::query()->create(array_merge($tourData, [
                'category' => 'regular_service',
                'journey_type' => 'one_way',
                'bus_id' => $bus->id,
                'journey_date' => '2026-12-15',
                'departure_date' => '2026-12-15',
                'departure_time' => '10:00',
                'arrival_date' => '2026-12-15',
                'arrival_time' => '18:00',
                'base_price' => 500,
            ]));
        }

        $this->actingAs($admin)
            ->get(route('admin.tours.index'))
            ->assertOk()
            ->assertSeeText('Active list tour')
            ->assertDontSeeText('Cancelled list tour');

        $this->get(route('admin.tours.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSeeText('Cancelled list tour')
            ->assertDontSeeText('Active list tour');

        $tour = Tour::query()->where('tour_code', 'TR-LIST-ACTIVE')->firstOrFail();
        $this->get(route('admin.tours.show', $tour))
            ->assertOk()
            ->assertDontSeeText('Tour amenities')
            ->assertDontSeeText('Assigned bus amenities');
    }

    public function test_tour_update_syncs_all_tour_amenities_as_one_assignment_group(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $oldTourAmenity = Amenity::query()->create(['name' => 'Old tour amenity']);
        $oldTourAmenity->modules()->create(['module_key' => 'tour']);
        $newTourAmenity = Amenity::query()->create(['name' => 'Included refreshments']);
        $newTourAmenity->modules()->create(['module_key' => 'tour']);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-PACKAGE-UPDATE',
            'tour_name' => 'Package update tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'status' => 'draft',
        ]);
        $tour->amenities()->attach($oldTourAmenity->id);

        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'amenity_ids' => [$newTourAmenity->id],
            ]))
            ->assertRedirect(route('admin.tours.show', $tour));

        $this->assertSame([$newTourAmenity->id], $tour->fresh()->amenities()->pluck('amenities.id')->all());
        $this->assertDatabaseMissing('amenity_assignments', [
            'amenity_id' => $oldTourAmenity->id,
            'amenitable_type' => 'tour',
            'amenitable_id' => $tour->id,
        ]);
    }

    public function test_tour_amenities_must_be_available_for_tours(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $busAmenity = Amenity::query()->create(['name' => 'Bus-only feature']);
        $busAmenity->modules()->create(['module_key' => 'bus']);

        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), $this->validTourData([
                'bus_id' => $bus->id,
                'amenity_ids' => [$busAmenity->id],
            ]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors(['amenity_ids']);

        $this->assertDatabaseCount('tours', 0);
    }

    public function test_tour_creation_rejects_an_online_payment_percentage_over_one_hundred(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);

        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), $this->validTourData([
                'bus_id' => $bus->id,
                'online_payment_percentage' => 100.01,
            ]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors(['online_payment_percentage']);

        $this->assertDatabaseCount('tours', 0);
    }

    public function test_journey_date_defaults_to_the_departure_date(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $tourData = $this->validTourData([
            'tour_code' => 'TR-JOURNEY-DATE',
            'bus_id' => $bus->id,
            'departure_date' => '2026-12-18',
            'arrival_date' => '2026-12-18',
        ]);
        unset($tourData['journey_date']);

        $this->actingAs($admin)
            ->post(route('admin.tours.store'), $tourData)
            ->assertRedirect();

        $tour = Tour::query()->where('tour_code', 'TR-JOURNEY-DATE')->firstOrFail();

        $this->assertSame('2026-12-18', $tour->journey_date->toDateString());
    }

    public function test_schedule_step_shows_only_the_required_date_and_time_fields(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.tours.create'));

        $response->assertOk()
            ->assertSee('name="departure_date"', false)
            ->assertSee('name="departure_time"', false)
            ->assertSee('name="arrival_date"', false)
            ->assertSee('name="arrival_time"', false)
            ->assertSee('name="reporting_time"', false)
            ->assertSee('name="boarding_start_time"', false)
            ->assertSee('name="boarding_closing_time"', false)
            ->assertDontSee('name="journey_date"', false)
            ->assertDontSee('name="estimated_duration_minutes"', false);
    }

    public function test_tour_update_recalculates_available_seat_prices_without_changing_booked_prices(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-PRICE-UPDATE',
            'tour_name' => 'Price Update Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'status' => 'draft',
        ]);
        $tour->seatInventories()->create([
            'bus_id' => $bus->id,
            'seat_number' => 'A1',
            'seat_type' => 'regular_seat',
            'deck_number' => 1,
            'layout_snapshot' => ['seat_number' => 'A1', 'type' => 'regular_seat', 'deck_number' => 1],
            'availability_status' => 'available',
            'price' => 500,
        ]);
        $tour->seatInventories()->create([
            'bus_id' => $bus->id,
            'seat_number' => 'B1',
            'seat_type' => 'sleeper_berth',
            'deck_number' => 1,
            'layout_snapshot' => ['seat_number' => 'B1', 'type' => 'sleeper_berth', 'deck_number' => 1],
            'availability_status' => 'booked',
            'price' => 650,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
                'base_price' => 800,
                'seater_price' => 900,
                'online_payment_percentage' => 35,
            ]))
            ->assertRedirect(route('admin.tours.show', $tour));

        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'A1',
            'availability_status' => 'available',
            'price' => 900,
        ]);
        $this->assertDatabaseHas('tour_seat_inventories', [
            'tour_id' => $tour->id,
            'seat_number' => 'B1',
            'availability_status' => 'booked',
            'price' => 650,
        ]);
        $this->assertSame('35.00', $tour->fresh()->online_payment_percentage);
    }

    public function test_tour_update_accepts_existing_schedule_times_with_seconds(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $otherBus = Bus::factory()->create(['status' => 'active']);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-UPDATE-SECONDS',
            'tour_name' => 'Update Seconds Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'status' => 'draft',
        ]);
        Tour::query()->create([
            'tour_code' => 'TR-EXISTING-SECONDS',
            'tour_name' => 'Existing Seconds Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $otherBus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '21:00:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '23:00:00',
            'base_price' => 500,
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), $this->validTourData([
                'tour_code' => $tour->tour_code,
                'tour_name' => $tour->tour_name,
                'bus_id' => $bus->id,
            ]))
            ->assertRedirect(route('admin.tours.show', $tour));
    }

    public function test_tour_creation_rejects_an_overlapping_bus_assignment(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        Tour::query()->create([
            'tour_code' => 'TR-EXISTING',
            'tour_name' => 'Existing Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '22:00',
            'arrival_date' => '2026-12-16',
            'arrival_time' => '05:00',
            'base_price' => 700,
            'online_payment_percentage' => 20,
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), $this->validTourData([
                'tour_code' => 'TR-OVERLAP',
                'bus_id' => $bus->id,
                'journey_date' => '2026-12-16',
                'departure_date' => '2026-12-16',
                'departure_time' => '03:00',
                'arrival_date' => '2026-12-16',
                'arrival_time' => '08:00',
            ]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors(['bus_id']);
    }

    public function test_tour_status_transition_and_seat_status_are_enforced(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-STATUS',
            'tour_name' => 'Status Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-20',
            'departure_date' => '2026-12-20',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-20',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'status' => 'draft',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tours.status', $tour), ['status' => 'published'])
            ->assertSessionHasErrors(['status']);

        $this->post(route('admin.tours.status', $tour), ['status' => 'scheduled'])
            ->assertRedirect();
        $this->assertSame('scheduled', $tour->fresh()->status);

        $seat = $tour->seatInventories()->create([
            'bus_id' => $bus->id,
            'seat_number' => 'A1',
            'seat_type' => 'regular_seat',
            'deck_number' => 1,
            'layout_snapshot' => ['seat_number' => 'A1', 'type' => 'regular_seat'],
            'availability_status' => 'available',
        ]);

        $this->patch(route('admin.tours.seats.update', [$tour, $seat]), ['availability_status' => 'admin_blocked'])
            ->assertRedirect();
        $this->assertSame('admin_blocked', $seat->fresh()->availability_status);
    }

    public function test_duplicate_tour_is_saved_as_draft_with_fresh_inventory(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active', 'total_seats' => 1]);
        $tour = Tour::query()->create([
            'tour_code' => 'TR-DUPLICATE',
            'tour_name' => 'Duplicate Tour',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => '2026-12-21',
            'departure_date' => '2026-12-21',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-21',
            'arrival_time' => '18:00',
            'base_price' => 500,
            'status' => 'published',
        ]);
        $tour->update(['main_image' => 'tours/original-primary.jpg']);
        $tour->images()->create(['image_path' => 'tours/original-secondary.jpg']);
        Storage::disk('public')->put('tours/original-primary.jpg', 'primary');
        Storage::disk('public')->put('tours/original-secondary.jpg', 'secondary');

        $this->actingAs($admin)
            ->post(route('admin.tours.duplicate', $tour))
            ->assertRedirect();

        $copy = Tour::query()->where('id', '!=', $tour->id)->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertNotSame($tour->tour_code, $copy->tour_code);
        $this->assertDatabaseCount('tour_seat_inventories', 1);
        $this->assertNotSame($tour->main_image, $copy->main_image);
        $this->assertNotSame($tour->images->first()->image_path, $copy->images->first()->image_path);
        Storage::disk('public')->assertExists($tour->main_image);
        Storage::disk('public')->assertExists($tour->images->first()->image_path);
        Storage::disk('public')->assertExists($copy->main_image);
        Storage::disk('public')->assertExists($copy->images->first()->image_path);
    }

    private function admin(): User
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function validTourData(array $overrides = []): array
    {
        return array_merge([
            'tour_name' => 'Coastal Day Tour',
            'tour_code' => 'TR-TEST-0001',
            'description' => 'A test tour.',
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'status' => 'draft',
            'journey_date' => '2026-12-15',
            'departure_date' => '2026-12-15',
            'departure_time' => '10:00',
            'arrival_date' => '2026-12-15',
            'arrival_time' => '18:00',
            'source' => 'Jaipur',
            'destination' => 'Delhi',
            'base_price' => 700,
            'online_payment_percentage' => 20,
            'stops' => [],
            'pricing_rules' => [],
        ], $overrides);
    }
}
