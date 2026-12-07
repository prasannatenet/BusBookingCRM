<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    public function edit(): View
    {
        $profile = CompanyProfile::query()->first() ?? new CompanyProfile(['company_name' => config('app.name')]);

        return view('admin.company-profile.edit', ['profile' => $profile]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'mobile_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'social_links.facebook' => ['nullable', 'url', 'max:500'],
            'social_links.instagram' => ['nullable', 'url', 'max:500'],
            'social_links.x' => ['nullable', 'url', 'max:500'],
            'social_links.youtube' => ['nullable', 'url', 'max:500'],
            'social_links.linkedin' => ['nullable', 'url', 'max:500'],
        ]);

        $profile = CompanyProfile::query()->first() ?? new CompanyProfile;
        $oldPaths = [];
        foreach (['logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $pathField = $field.'_path';
                $oldPaths[] = $profile->{$pathField};
                $data[$pathField] = $request->file($field)->storePublicly('company-profile', 'public');
            }
        }

        $profile->fill([
            'company_name' => $data['company_name'],
            'mobile_number' => $data['mobile_number'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'social_links' => array_filter($data['social_links'] ?? []),
            'logo_path' => $data['logo_path'] ?? $profile->logo_path,
            'favicon_path' => $data['favicon_path'] ?? $profile->favicon_path,
        ])->save();

        Storage::disk('public')->delete(array_filter($oldPaths));

        return back()->with('success', 'Company profile updated.');
    }
}
