<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\Role;
use App\Models\SeatLayoutTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_new_bus_form(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.buses.create'))
            ->assertOk()
            ->assertSeeText('Add a new bus')
            ->assertSee('name="bus_name"', false)
            ->assertSee('name="registration_number"', false)
            ->assertSee('name="categories[]"', false)
            ->assertSee('name="total_seats"', false)
            ->assertSee('name="primary_driver_id"', false)
            ->assertSee('data-wizard-submit', false);
    }

    public function test_admin_creates_a_bus_with_images_staff_and_amenities(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $driverRole = Role::query()->where('slug', 'driver')->firstOrFail();
        $conductorRole = Role::query()->where('slug', 'conductor')->firstOrFail();
        $driver = User::factory()->create(['role_id' => $driverRole->id]);
        Driver::query()->create([
            'user_id' => $driver->id, 'driver_code' => 'DR-BUS-TEST', 'full_name' => $driver->name,
            'mobile_number' => '9876543210', 'email' => $driver->email,
            'license_number' => 'DL-BUS-TEST', 'status' => 'active',
        ]);
        $conductor = User::factory()->create(['role_id' => $conductorRole->id]);
        $amenity = Amenity::query()->create(['name' => 'Wi-Fi']);
        $amenity->modules()->create(['module_key' => 'bus']);

        $response = $this->actingAs($admin)->post(route('admin.buses.store'), [
            ...$this->validBusData(),
            'primary_driver_id' => $driver->id,
            'conductor_id' => $conductor->id,
            'amenity_ids' => [$amenity->id],
            'main_image' => UploadedFile::fake()->image('main-bus.jpg'),
            'gallery_images' => [UploadedFile::fake()->image('gallery-bus.jpg')],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $bus = Bus::query()->where('registration_number', 'BUS-1001')->firstOrFail();

        $response->assertRedirect(route('admin.buses.show', $bus));
        $this->assertModelExists($bus);
        $this->assertDatabaseHas('buses', [
            'id' => $bus->id,
            'primary_driver_id' => $driver->id,
            'conductor_id' => $conductor->id,
        ]);
        $this->assertDatabaseHas('amenity_assignments', [
            'amenity_id' => $amenity->id,
            'amenitable_id' => $bus->id,
            'amenitable_type' => 'bus',
        ]);
        $this->assertSame(['Wi-Fi'], $bus->amenities()->orderBy('name')->pluck('name')->all());
        $this->assertCount(1, $bus->images);
        Storage::disk('public')->assertExists($bus->main_image);
        Storage::disk('public')->assertExists($bus->images->first()->image_path);
    }

    public function test_guest_is_redirected_from_bus_management(): void
    {
        $this->get(route('admin.buses.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_role_is_forbidden_from_bus_management(): void
    {
        $role = Role::query()->where('slug', 'agent')->firstOrFail();
        $agent = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($agent)
            ->get(route('admin.buses.index'))
            ->assertForbidden();
    }

    public function test_bus_listing_filters_by_search_and_status(): void
    {
        $admin = $this->admin();
        Bus::factory()->create([
            'bus_name' => 'Coastal Express',
            'registration_number' => 'BUS-COASTAL',
            'status' => 'active',
        ]);
        Bus::factory()->create([
            'bus_name' => 'Mountain Coach',
            'registration_number' => 'BUS-MOUNTAIN',
            'status' => 'inactive',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.buses.index', ['search' => 'Coastal', 'status' => 'active']))
            ->assertOk()
            ->assertSeeText('Coastal Express')
            ->assertDontSeeText('Mountain Coach');
    }

    public function test_bus_listing_rejects_untrusted_sort_columns(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.buses.index'))
            ->get(route('admin.buses.index', ['sort' => 'registration_number; DROP TABLE buses']))
            ->assertSessionHasErrors(['sort']);

        $this->assertModelExists($bus);
    }

    public function test_bus_details_escape_user_provided_names(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['bus_name' => '<script>alert(1)</script>']);

        $this->actingAs($admin)
            ->get(route('admin.buses.show', $bus))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_can_update_bus_details(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create([
            'bus_name' => 'Original Coach',
            'registration_number' => 'BUS-ORIGINAL',
        ]);
        $amenity = Amenity::query()->create(['name' => 'Seat Wi-Fi']);
        $amenity->modules()->create(['module_key' => 'bus']);
        $bus->amenities()->attach($amenity->id);

        $this->actingAs($admin)
            ->get(route('admin.buses.edit', $bus))
            ->assertOk()
            ->assertSeeText('Bus amenities')
            ->assertSeeText('Seat Wi-Fi');

        $updatedData = $this->validBusData();
        $updatedData['bus_name'] = 'Updated Coastal Coach';
        $updatedData['registration_number'] = 'bus-original';

        $this->actingAs($admin)
            ->put(route('admin.buses.update', $bus), $updatedData)
            ->assertRedirect(route('admin.buses.show', $bus));

        $this->assertSame('Updated Coastal Coach', $bus->fresh()->bus_name);
        $this->assertSame('BUS-ORIGINAL', $bus->fresh()->registration_number);
    }

    public function test_bus_details_and_seat_layout_builder_render(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['total_decks' => 2]);
        $bus->seatLayouts()->create([
            'layout_name' => 'Lower deck',
            'deck_number' => 1,
            'layout_data' => [
                'version' => 1,
                'mode' => 'seater',
                'rows' => 2,
                'columns' => 3,
                'seats' => [$this->layoutItem('seat-1', 'regular_seat', 'A1', 1, 1, 1)],
                'elements' => [$this->layoutItem('aisle-1', 'aisle', null, 1, 1, 2)],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.buses.show', $bus))
            ->assertOk()
            ->assertSeeText('Permanent seat layouts')
            ->assertSeeText('A1')
            ->assertSeeText('1 seats');

        $this->get(route('admin.buses.seat-layouts.edit', $bus))
            ->assertOk()
            ->assertSee('data-layout-form', false)
            ->assertSee('data-layout-state', false)
            ->assertSee('data-bus-floor-plan', false)
            ->assertSee('data-exit-rail="left"', false)
            ->assertSee('Exit / window edge')
            ->assertSeeText('Upper deck');
    }

    public function test_staff_assignment_rejects_a_user_without_the_driver_role(): void
    {
        $admin = $this->admin();
        $otherRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::factory()->create(['role_id' => $otherRole->id]);

        $this->actingAs($admin)
            ->from(route('admin.buses.create'))
            ->post(route('admin.buses.store'), [
                ...$this->validBusData(),
                'primary_driver_id' => $user->id,
            ])
            ->assertSessionHasErrors(['primary_driver_id']);

        $this->assertDatabaseCount('buses', 0);
    }

    public function test_seat_layouts_save_seats_and_non_seat_elements_separately_for_each_deck(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['total_decks' => 2]);
        $layouts = [
            $this->layout(1, 'Lower', [
                $this->layoutItem('seat-l1', 'regular_seat', 'L1', 1, 1, 1),
                $this->layoutItem('aisle-l1', 'aisle', null, 1, 1, 2),
            ]),
            $this->layout(2, 'Upper', [
                $this->layoutItem('berth-u1', 'sleeper_berth', 'U1', 2, 1, 1),
                $this->layoutItem('stairs-u1', 'stair', null, 2, 1, 2),
            ]),
        ];

        $this->actingAs($admin)
            ->from(route('admin.buses.seat-layouts.edit', $bus))
            ->put(route('admin.buses.seat-layouts.update', $bus), [
                'layouts_payload' => json_encode($layouts, JSON_THROW_ON_ERROR),
                'template_name' => 'Two deck test layout',
            ])
            ->assertRedirect(route('admin.buses.seat-layouts.edit', $bus));

        $savedLayouts = $bus->fresh()->seatLayouts;
        $this->assertCount(2, $savedLayouts);
        $this->assertDatabaseHas('seat_layout_templates', ['name' => 'Two deck test layout']);
        $this->assertSame(['L1'], array_column($savedLayouts[0]->layout_data['seats'], 'seat_number'));
        $this->assertSame(['aisle'], array_column($savedLayouts[0]->layout_data['elements'], 'type'));
        $this->assertSame(1, $bus->fresh()->total_seats);
        $this->assertSame(1, $bus->fresh()->total_berths);
    }

    public function test_duplicate_seat_numbers_are_rejected_without_saving_a_layout(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create();
        $layouts = [
            $this->layout(1, 'Main deck', [
                $this->layoutItem('seat-one', 'regular_seat', 'A1', 1, 1, 1),
                $this->layoutItem('seat-two', 'ladies_seat', 'a1', 1, 1, 2),
            ]),
        ];

        $this->actingAs($admin)
            ->from(route('admin.buses.seat-layouts.edit', $bus))
            ->put(route('admin.buses.seat-layouts.update', $bus), [
                'layouts_payload' => json_encode($layouts, JSON_THROW_ON_ERROR),
            ])
            ->assertSessionHasErrors(['layouts.0.items.1.seat_number']);

        $this->assertDatabaseCount('seat_layouts', 0);
    }

    public function test_driver_and_emergency_exit_do_not_occupy_a_passenger_seat_cell(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create();
        $seat = $this->layoutItem('seat-a1', 'regular_seat', 'A1', 1, 1, 1);
        $driver = $this->layoutItem('driver-front', 'driver', null, 1, 1, 1);
        $exit = $this->layoutItem('window-exit', 'emergency_exit', null, 1, 1, 1);
        $exit['side'] = 'left';
        $exit['side_position'] = 50;
        $layout = $this->layout(1, 'Front-facing seater', [$seat, $driver, $exit]);

        $this->actingAs($admin)
            ->put(route('admin.buses.seat-layouts.update', $bus), [
                'layouts_payload' => json_encode([$layout], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.buses.seat-layouts.edit', $bus));

        $saved = $bus->fresh()->seatLayouts->firstOrFail();
        $this->assertSame(['A1'], array_column($saved->layout_data['seats'], 'seat_number'));
        $this->assertSame(['driver', 'emergency_exit'], array_column($saved->layout_data['elements'], 'type'));
        $this->assertSame('left', $saved->layout_data['elements'][1]['side']);
        $this->assertSame(1, $bus->fresh()->total_seats);
    }

    public function test_admin_can_save_multiple_emergency_exits_and_a_toilet_behind_the_driver_seat(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create();
        $driver = $this->layoutItem('driver-front', 'driver', null, 1, 1, 3);
        $toilet = [
            ...$this->layoutItem('toilet-front', 'toilet', null, 1, 1, 3),
            'side' => 'front',
        ];
        $seat = $this->layoutItem('seat-a1', 'regular_seat', 'A1', 1, 1, 3);
        $leftExit = [
            ...$this->layoutItem('exit-left', 'emergency_exit', null, 1, 1, 1),
            'side' => 'left',
            'side_position' => 25,
        ];
        $rightExit = [
            ...$this->layoutItem('exit-right', 'emergency_exit', null, 1, 2, 3),
            'side' => 'right',
            'side_position' => 75,
        ];
        $layout = $this->layout(1, 'Lower deck', [$driver, $toilet, $seat, $leftExit, $rightExit]);

        $this->actingAs($admin)
            ->put(route('admin.buses.seat-layouts.update', $bus), [
                'layouts_payload' => json_encode([$layout], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.buses.seat-layouts.edit', $bus));

        $saved = $bus->fresh()->seatLayouts->firstOrFail();
        $this->assertSame(
            ['driver', 'toilet', 'emergency_exit', 'emergency_exit'],
            array_column($saved->layout_data['elements'], 'type'),
        );
        $this->assertSame('front', $saved->layout_data['elements'][1]['side']);
        $this->assertSame(['left', 'right'], [
            $saved->layout_data['elements'][2]['side'],
            $saved->layout_data['elements'][3]['side'],
        ]);
        $this->assertSame(1, $bus->fresh()->total_seats);

        $this->actingAs($admin)
            ->get(route('admin.buses.show', $bus))
            ->assertOk()
            ->assertSee('bus-toilet-bay', false)
            ->assertSeeText('Toilet');

        $this->actingAs($admin)
            ->get(route('admin.buses.seat-layouts.edit', $bus))
            ->assertOk()
            ->assertSee('data-toilet-bay', false)
            ->assertSeeText('Position along edge (%)');
    }

    public function test_bus_status_can_be_changed_to_under_maintenance(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['status' => 'active']);

        $this->actingAs($admin)
            ->patch(route('admin.buses.status', $bus), ['status' => 'maintenance'])
            ->assertRedirect();

        $this->assertSame('maintenance', $bus->fresh()->status);
    }

    public function test_bus_deletion_removes_associated_image_files(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bus = Bus::factory()->create(['main_image' => 'buses/main.jpg']);
        $amenity = Amenity::query()->create(['name' => 'Delete test amenity']);
        $amenity->modules()->create(['module_key' => 'bus']);
        $bus->amenities()->attach($amenity->id);
        $image = $bus->images()->create(['image_path' => 'buses/gallery.jpg']);
        Storage::disk('public')->put($bus->main_image, 'main');
        Storage::disk('public')->put($image->image_path, 'gallery');

        $this->actingAs($admin)
            ->delete(route('admin.buses.destroy', $bus))
            ->assertRedirect(route('admin.buses.index'));

        $this->assertModelMissing($bus);
        $this->assertDatabaseMissing('bus_images', ['id' => $image->id]);
        $this->assertDatabaseMissing('amenity_assignments', [
            'amenity_id' => $amenity->id,
            'amenitable_type' => 'bus',
            'amenitable_id' => $bus->id,
        ]);
        Storage::disk('public')->assertMissing('buses/main.jpg');
        Storage::disk('public')->assertMissing('buses/gallery.jpg');
    }

    public function test_layout_template_can_be_applied_to_another_bus(): void
    {
        $admin = $this->admin();
        $sourceBus = Bus::factory()->create();
        $template = SeatLayoutTemplate::query()->create([
            'name' => 'Standard template',
            'layout_data' => [
                'version' => 1,
                'total_decks' => 1,
                'layouts' => [[
                    'deck_number' => 1,
                    'layout_name' => 'Standard deck',
                    'data' => [
                        'version' => 1,
                        'mode' => 'mixed',
                        'rows' => 2,
                        'columns' => 3,
                        'seats' => [$this->layoutItem('seat', 'regular_seat', 'A1', 1, 1, 1)],
                        'elements' => [$this->layoutItem('aisle', 'aisle', null, 1, 1, 2)],
                    ],
                ]],
            ],
        ]);
        $targetBus = Bus::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.buses.seat-layouts.templates.apply', [$targetBus, $template]))
            ->assertRedirect();

        $this->assertDatabaseHas('seat_layouts', [
            'bus_id' => $targetBus->id,
            'layout_name' => 'Standard deck',
        ]);
        $this->assertSame(1, $targetBus->fresh()->total_seats);
        $this->assertSame(40, $sourceBus->fresh()->total_seats);
    }

    public function test_duplicating_a_deck_generates_unique_target_seat_numbers(): void
    {
        $admin = $this->admin();
        $bus = Bus::factory()->create(['total_decks' => 2]);
        $source = $bus->seatLayouts()->create([
            'layout_name' => 'Lower deck',
            'deck_number' => 1,
            'layout_data' => [
                'version' => 1,
                'mode' => 'seater',
                'rows' => 2,
                'columns' => 3,
                'seats' => [
                    $this->layoutItem('seat-1', 'regular_seat', 'A1', 1, 1, 1),
                    $this->layoutItem('seat-2', 'regular_seat', 'D2-A1', 1, 1, 2),
                ],
                'elements' => [],
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.buses.seat-layouts.duplicate', [$bus, $source]), ['target_deck' => 2])
            ->assertRedirect();

        $upperDeck = $bus->fresh()->seatLayouts->firstWhere('deck_number', 2);
        $this->assertSame(
            ['D2-A1-2', 'D2-D2-A1'],
            array_column($upperDeck->layout_data['seats'], 'seat_number'),
        );
        $this->assertSame(4, $bus->fresh()->total_seats);
    }

    private function admin(): User
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validBusData(): array
    {
        return [
            'bus_name' => 'Coastal Express',
            'registration_number' => 'bus-1001',
            'operator_name' => 'Coastal Transit',
            'bus_model' => 'Cruiser',
            'manufacturer' => 'Volvo',
            'manufacturing_year' => 2022,
            'bus_type' => 'seater',
            'categories' => ['ac'],
            'description' => 'Comfortable coastal service.',
            'total_seats' => 40,
            'total_berths' => 0,
            'total_decks' => 1,
            'number_of_rows' => 10,
            'number_of_columns' => 4,
            'fuel_type' => 'diesel',
            'status' => 'active',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function layout(int $deck, string $name, array $items): array
    {
        return [
            'deck_number' => $deck,
            'layout_name' => $name,
            'mode' => 'mixed',
            'rows' => 2,
            'columns' => 3,
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function layoutItem(
        string $id,
        string $type,
        ?string $seatNumber,
        int $deck,
        int $row,
        int $column,
    ): array {
        return [
            'id' => $id,
            'type' => $type,
            'seat_number' => $seatNumber,
            'deck_number' => $deck,
            'row' => $row,
            'column' => $column,
            'x' => 50,
            'y' => 50,
            'rotation' => 0,
            'gender_restriction' => 'any',
            'pricing_category' => 'standard',
            'status' => 'available',
            'price' => null,
            'label' => $seatNumber === null ? ucfirst($type) : '',
        ];
    }
}
