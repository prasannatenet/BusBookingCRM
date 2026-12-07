<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_company_details_branding_and_social_links(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.company-profile.edit'))->assertOk()->assertSeeText('Company Profile');

        $response = $this->actingAs($admin)->put(route('admin.company-profile.update'), [
            'company_name' => 'North Star Travel',
            'mobile_number' => '+91 9876543210',
            'email' => 'hello@northstar.example',
            'address' => '12 Lake Road, Pune',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
            'social_links' => ['facebook' => 'https://facebook.com/northstar', 'instagram' => '', 'x' => '', 'youtube' => '', 'linkedin' => ''],
        ]);

        $response->assertSessionHasNoErrors();
        $profile = CompanyProfile::query()->firstOrFail();
        $this->assertSame('North Star Travel', $profile->company_name);
        $this->assertSame(['facebook' => 'https://facebook.com/northstar'], $profile->social_links);
        Storage::disk('public')->assertExists($profile->logo_path);
        Storage::disk('public')->assertExists($profile->favicon_path);

        $this->get(route('tours.index'))
            ->assertOk()
            ->assertSee('North Star Travel')
            ->assertSee('hello@northstar.example')
            ->assertSee('https://facebook.com/northstar');
    }

    public function test_company_profile_is_only_accessible_to_admins_and_invalid_social_urls_are_rejected(): void
    {
        $this->get(route('admin.company-profile.edit'))->assertRedirect(route('admin.login'));

        $response = $this->actingAs($this->admin())->put(route('admin.company-profile.update'), [
            'company_name' => 'North Star Travel',
            'social_links' => ['facebook' => 'javascript:alert(1)'],
        ]);

        $response->assertSessionHasErrors('social_links.facebook');
        $this->assertDatabaseCount('company_profiles', 0);
    }

    private function admin(): User
    {
        $role = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }
}
