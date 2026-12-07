@extends('admin.layouts.app')

@section('title', 'Company Profile')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4"><h1 class="h3 mb-1">Company Profile</h1><p class="text-muted mb-0">Manage the company details shown across your website and notifications.</p></div>
    <form method="POST" action="{{ route('admin.company-profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-semibold py-3"><i class="bi bi-building me-2 text-primary"></i>Company details</div><div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label" for="company_name">Company name <span class="text-danger">*</span></label><input class="form-control" id="company_name" name="company_name" value="{{ old('company_name', $profile->company_name) }}" required maxlength="255"></div>
            <div class="col-md-6"><label class="form-label" for="mobile_number">Mobile number</label><input class="form-control" id="mobile_number" name="mobile_number" value="{{ old('mobile_number', $profile->mobile_number) }}" maxlength="30" autocomplete="tel"></div>
            <div class="col-md-6"><label class="form-label" for="email">Company email</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email', $profile->email) }}" maxlength="255" autocomplete="email"></div>
            <div class="col-md-6"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="3" maxlength="2000">{{ old('address', $profile->address) }}</textarea></div>
        </div></div>
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-semibold py-3"><i class="bi bi-image me-2 text-primary"></i>Brand images</div><div class="card-body row g-4">
            <div class="col-md-6"><label class="form-label" for="logo">Company logo</label><input class="form-control" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp"><div class="form-text">PNG, JPG, or WebP up to 2 MB.</div>@if($profile->logo_path)<img class="mt-3 border rounded p-2" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->logo_path) }}" alt="Current company logo" style="max-width:220px;max-height:90px;object-fit:contain">@endif</div>
            <div class="col-md-6"><label class="form-label" for="favicon">Favicon</label><input class="form-control" type="file" id="favicon" name="favicon" accept="image/png,image/jpeg,image/webp"><div class="form-text">PNG, JPG, or WebP up to 1 MB. A square image works best.</div>@if($profile->favicon_path)<img class="mt-3 border rounded p-2" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->favicon_path) }}" alt="Current favicon" style="width:56px;height:56px;object-fit:contain">@endif</div>
        </div></div>
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-semibold py-3"><i class="bi bi-share me-2 text-primary"></i>Social media</div><div class="card-body row g-3">
            @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'] as $key => $label)
                <div class="col-md-6"><label class="form-label" for="social_{{ $key }}">{{ $label }}</label><input class="form-control" type="url" id="social_{{ $key }}" name="social_links[{{ $key }}]" value="{{ old('social_links.'.$key, $profile->social_links[$key] ?? '') }}" placeholder="https://"></div>
            @endforeach
        </div></div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Save company profile</button>
    </form>
</div>
@endsection
