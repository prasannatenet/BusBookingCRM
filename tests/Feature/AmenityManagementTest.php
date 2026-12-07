<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\AmenityCategory;
use App\Models\Bus;
use App\Models\Role;
use App\Models\User;
use App\Services\AmenityImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AmenityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_amenity_for_multiple_registered_modules(): void
    {
        $admin = $this->admin();
        $category = $this->category('Comfort');

        $this->actingAs($admin)
            ->get(route('admin.amenities.create'))
            ->assertOk()
            ->assertSeeText('Amenity name')
            ->assertSee('data-icon-search', false)
            ->assertSee('name="modules[]"', false)
            ->assertDontSee('name="category_id"', false);

        $response = $this->actingAs($admin)->post(route('admin.amenities.store'), [
            'name' => 'Tour Guide',
            'category_id' => $category->id,
            'description' => 'A qualified local guide.',
            'icon' => 'bi bi-person-walking',
            'modules' => ['tour', 'travel_package'],
            'status' => 'active',
            'sort_order' => 3,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('amenities', 1);
        $this->assertDatabaseHas('amenities', ['name' => 'Tour Guide']);
        $amenity = Amenity::query()->where('name', 'Tour Guide')->firstOrFail();
        $response->assertRedirect(route('admin.amenities.show', $amenity));
        $this->assertSame('tour-guide', $amenity->slug);
        $this->assertSame(['tour', 'travel_package'], $amenity->modules()->orderBy('module_key')->pluck('module_key')->all());

        $this->get(route('admin.amenities.edit', $amenity))
            ->assertOk()
            ->assertDontSee('name="category_id"', false);

        $this->put(route('admin.amenities.update', $amenity), [
            'name' => 'Tour Guide',
            'slug' => 'tour-guide',
            'description' => 'A qualified local guide.',
            'icon' => 'bi bi-person-walking',
            'modules' => ['tour', 'travel_package'],
            'status' => 'active',
            'sort_order' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('amenities', [
            'id' => $amenity->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_admin_can_create_an_amenity_without_selecting_a_category(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.amenities.create'))
            ->post(route('admin.amenities.store'), [
                'name' => 'Drinking water',
                'modules' => ['tour'],
                'status' => 'active',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('amenities', [
            'name' => 'Drinking water',
            'category_id' => null,
        ]);

        $this->get(route('admin.tours.create'))
            ->assertOk()
            ->assertSeeText('Drinking water')
            ->assertSeeText('Uncategorized');
    }

    public function test_admin_can_filter_amenities_by_module_and_search(): void
    {
        $admin = $this->admin();
        $this->amenity('Tour guide service', 'tour');
        $this->amenity('Bus Wi-Fi', 'bus');

        $this->actingAs($admin)
            ->get(route('admin.amenities.index', ['search' => 'Tour', 'module' => 'tour']))
            ->assertOk()
            ->assertSeeText('Tour guide service')
            ->assertDontSeeText('Bus Wi-Fi');
    }

    public function test_guest_and_non_admin_cannot_manage_amenities(): void
    {
        $this->get(route('admin.amenities.index'))
            ->assertRedirect(route('admin.login'));

        $agentRole = Role::query()->where('slug', 'agent')->firstOrFail();
        $agent = User::factory()->create(['role_id' => $agentRole->id]);

        $this->actingAs($agent)
            ->get(route('admin.amenities.index'))
            ->assertForbidden();
    }

    public function test_admin_can_manage_categories_and_category_used_by_an_amenity_is_protected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.amenity-categories.index'))
            ->assertOk()
            ->assertSeeText('Amenity categories');

        $this->get(route('admin.amenity-categories.create'))
            ->assertOk()
            ->assertSeeText('Create category');

        $this->post(route('admin.amenity-categories.store'), [
            'name' => 'Accessibility',
            'description' => 'Access features',
            'icon' => 'bi bi-person-walking',
            'status' => 'active',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.amenity-categories.index'));

        $category = AmenityCategory::query()->where('slug', 'accessibility')->firstOrFail();
        $this->get(route('admin.amenity-categories.edit', $category))
            ->assertOk()
            ->assertSeeText('Edit category');

        $amenity = $this->amenity('Wheelchair access', 'bus');
        $amenity->update(['category_id' => $category->id]);

        $this->delete(route('admin.amenity-categories.destroy', $category))
            ->assertSessionHasErrors(['category']);

        $this->assertModelExists($category);
    }

    public function test_assigned_amenities_cannot_be_deleted_and_deactivation_preserves_assignments(): void
    {
        $admin = $this->admin();
        $amenity = $this->amenity('Wi-Fi', 'bus');
        $bus = Bus::factory()->create();
        $bus->amenities()->attach($amenity->id);

        $this->actingAs($admin)
            ->delete(route('admin.amenities.destroy', $amenity))
            ->assertSessionHasErrors(['amenity']);

        $this->patch(route('admin.amenities.status', $amenity), ['status' => 'inactive'])
            ->assertRedirect();

        $this->assertDatabaseHas('amenity_assignments', [
            'amenity_id' => $amenity->id,
            'amenitable_type' => 'bus',
            'amenitable_id' => $bus->id,
        ]);

        $this->from(route('admin.buses.create'))
            ->post(route('admin.buses.store'), [
                ...$this->validBusData(),
                'amenity_ids' => [$amenity->id],
            ])
            ->assertRedirect(route('admin.buses.create'))
            ->assertSessionHasErrors(['amenity_ids']);
    }

    public function test_updating_one_bus_does_not_change_another_buses_amenity_assignments(): void
    {
        $admin = $this->admin();
        $amenity = $this->amenity('Wi-Fi', 'bus');
        $firstBus = Bus::factory()->create(['registration_number' => 'BUS-ISOLATION-1']);
        $secondBus = Bus::factory()->create(['registration_number' => 'BUS-ISOLATION-2']);
        $firstBus->amenities()->attach($amenity->id);
        $secondBus->amenities()->attach($amenity->id);

        $this->actingAs($admin)
            ->put(route('admin.buses.update', $firstBus), $this->validBusData([
                'bus_name' => 'Updated Coach',
                'registration_number' => 'BUS-ISOLATION-1',
            ]))
            ->assertRedirect(route('admin.buses.show', $firstBus));

        $this->assertSame([], $firstBus->fresh()->amenities()->pluck('amenities.id')->all());
        $this->assertSame([$amenity->id], $secondBus->fresh()->amenities()->pluck('amenities.id')->all());
    }

    public function test_uploaded_svg_is_sanitized_before_it_is_stored(): void
    {
        Storage::fake('public');
        $upload = UploadedFile::fake()->createWithContent(
            'danger.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" onload="alert(1)"><script>alert(1)</script><path d="M0 0 L10 10" fill="currentColor"/><image href="https://invalid.test/image.png"/></svg>',
        );

        $path = app(AmenityImageService::class)->store($upload);
        $contents = Storage::disk('public')->get($path);

        $this->assertStringContainsString('<path', $contents);
        $this->assertStringNotContainsString('<script', $contents);
        $this->assertStringNotContainsString('onload', $contents);
        $this->assertStringNotContainsString('https://', $contents);
    }

    public function test_admin_uploads_a_sanitized_svg_with_an_amenity(): void
    {
        Storage::fake('public');
        $category = $this->category('Connectivity');
        $upload = UploadedFile::fake()->createWithContent(
            'wireless.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" onload="alert(1)"><script>alert(1)</script><path d="M0 0 L10 10"/></svg>',
        );

        $this->actingAs($this->admin())
            ->post(route('admin.amenities.store'), [
                'name' => 'Wireless link',
                'category_id' => $category->id,
                'modules' => ['bus', 'hotel'],
                'status' => 'active',
                'image' => $upload,
            ])
            ->assertRedirect();

        $amenity = Amenity::query()->where('name', 'Wireless link')->firstOrFail();
        $this->assertStringEndsWith('.svg', $amenity->image);
        Storage::disk('public')->assertExists($amenity->image);
        $contents = Storage::disk('public')->get($amenity->image);
        $this->assertStringNotContainsString('<script', $contents);
        $this->assertStringNotContainsString('onload', $contents);
    }

    public function test_inactive_categories_cannot_be_used_for_new_amenities(): void
    {
        $category = $this->category('Safety');
        $category->update(['status' => 'inactive']);

        $this->actingAs($this->admin())
            ->from(route('admin.amenities.create'))
            ->post(route('admin.amenities.store'), [
                'name' => 'Emergency kit',
                'category_id' => $category->id,
                'modules' => ['bus'],
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.amenities.create'))
            ->assertSessionHasErrors(['category_id']);

        $this->assertDatabaseMissing('amenities', ['name' => 'Emergency kit']);
    }

    public function test_duplicate_amenity_names_are_rejected_with_validation_errors(): void
    {
        $admin = $this->admin();
        $category = AmenityCategory::query()->where('slug', 'general')->firstOrFail();
        $this->amenity('Wi-Fi', 'bus');

        $this->actingAs($admin)
            ->from(route('admin.amenities.create'))
            ->post(route('admin.amenities.store'), [
                'name' => 'Wi-Fi',
                'category_id' => $category->id,
                'modules' => ['bus'],
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.amenities.create'))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('amenities', 1);
    }

    public function test_duplicate_category_names_are_rejected_with_validation_errors(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.amenity-categories.create'))
            ->post(route('admin.amenity-categories.store'), [
                'name' => 'General',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.amenity-categories.create'))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('amenity_categories', 1);
    }

    private function admin(): User
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function category(string $name): AmenityCategory
    {
        return AmenityCategory::query()->create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'status' => 'active',
        ]);
    }

    private function amenity(string $name, string $module): Amenity
    {
        $amenity = Amenity::query()->create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'status' => 'active',
        ]);
        $amenity->modules()->create(['module_key' => $module]);

        return $amenity;
    }

    private function validBusData(array $overrides = []): array
    {
        return array_merge([
            'bus_name' => 'Test Coach',
            'registration_number' => 'BUS-TEST-1',
            'operator_name' => 'Test Transit',
            'bus_type' => 'seater',
            'categories' => ['ac'],
            'total_seats' => 20,
            'total_berths' => 0,
            'total_decks' => 1,
            'number_of_rows' => 5,
            'number_of_columns' => 4,
            'status' => 'active',
        ], $overrides);
    }
}
