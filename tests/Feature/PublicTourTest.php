<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Bus;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_and_view_published_tours_without_logging_in(): void
    {
        $bus = Bus::factory()->create(['status' => 'active']);
        $tour = $this->createTour($bus, 'TR-PUBLIC-001', 'Coastal Discovery', 'published', now()->addDay()->toDateString());
        $tour->update(['main_image' => 'tours/coastal-primary.jpg']);
        $tour->images()->create(['image_path' => 'tours/coastal-secondary.jpg']);
        $tourAmenity = Amenity::query()->create(['name' => 'Drinking water']);
        $tourAmenity->modules()->create(['module_key' => 'tour']);
        $tour->amenities()->attach($tourAmenity->id);
        $busAmenity = Amenity::query()->create(['name' => 'Bus Wi-Fi']);
        $busAmenity->modules()->create(['module_key' => 'bus']);
        $bus->amenities()->attach($busAmenity->id);
        $mealAmenity = Amenity::query()->create(['name' => 'Meals included']);
        $mealAmenity->modules()->create(['module_key' => 'tour']);
        $tour->amenities()->attach($mealAmenity->id);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Coastal Discovery');

        $this->get(route('tours.index'))
            ->assertOk()
            ->assertSeeText('Coastal Discovery')
            ->assertSeeText('Drinking water')
            ->assertSeeText('Meals included')
            ->assertSeeText('Tour amenities')
            ->assertDontSeeText('Package inclusions')
            ->assertSee('tours/coastal-primary.jpg')
            ->assertSeeText('Book this tour')
            ->assertSeeText('View details')
            ->assertSee('<a class="public-tour-action public-tour-action-primary" href="'.route('tours.show', $tour).'">', false)
            ->assertSee('<a class="public-tour-action public-tour-action-secondary" href="'.route('tours.show', $tour).'">', false)
            ->assertDontSeeText('Bus amenities')
            ->assertDontSeeText('Bus Wi-Fi');

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSeeText('Coastal Discovery')
            ->assertSeeText('Tour amenities')
            ->assertSeeText('Drinking water')
            ->assertDontSeeText('Package inclusions')
            ->assertSeeText('Meals included')
            ->assertSeeText('Bus amenities')
            ->assertSeeText('Bus Wi-Fi')
            ->assertSeeText('More tour photos')
            ->assertSee('tours/coastal-secondary.jpg');

        $this->assertGuest();
    }

    public function test_public_tours_hide_unpublished_cancelled_and_past_trips(): void
    {
        $bus = Bus::factory()->create(['status' => 'active']);
        $upcomingTour = $this->createTour($bus, 'TR-PUBLIC-002', 'Visible upcoming tour', 'published', now()->addDays(2)->toDateString());
        $draftTour = $this->createTour($bus, 'TR-PUBLIC-003', 'Hidden draft tour', 'draft', now()->addDays(3)->toDateString());
        $cancelledTour = $this->createTour($bus, 'TR-PUBLIC-004', 'Hidden cancelled tour', 'cancelled', now()->addDays(4)->toDateString());
        $pastTour = $this->createTour($bus, 'TR-PUBLIC-005', 'Hidden past tour', 'published', now()->subDay()->toDateString());

        $this->get(route('tours.index'))
            ->assertOk()
            ->assertSeeText('Visible upcoming tour')
            ->assertDontSeeText('Hidden draft tour')
            ->assertDontSeeText('Hidden cancelled tour')
            ->assertDontSeeText('Hidden past tour')
            ->assertDontSeeText('Tour amenities')
            ->assertDontSeeText('Bus amenities');

        foreach ([$draftTour, $cancelledTour, $pastTour] as $hiddenTour) {
            $this->get(route('tours.show', $hiddenTour))->assertNotFound();
        }

        $this->get(route('tours.show', $upcomingTour))
            ->assertOk()
            ->assertDontSeeText('Tour amenities')
            ->assertDontSeeText('Bus amenities');
        $this->assertGuest();
    }

    private function createTour(Bus $bus, string $code, string $name, string $status, string $departureDate): Tour
    {
        return Tour::query()->create([
            'tour_code' => $code,
            'tour_name' => $name,
            'category' => 'regular_service',
            'journey_type' => 'one_way',
            'bus_id' => $bus->id,
            'journey_date' => $departureDate,
            'departure_date' => $departureDate,
            'departure_time' => '10:00',
            'arrival_date' => $departureDate,
            'arrival_time' => '18:00',
            'source' => 'Jaipur',
            'destination' => 'Udaipur',
            'base_price' => 500,
            'status' => $status,
        ]);
    }
}
