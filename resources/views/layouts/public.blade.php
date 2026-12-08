<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tours') | {{ $companyProfile?->company_name ?? config('app.name') }}</title>
    @if($companyProfile?->favicon_path)<link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($companyProfile->favicon_path) }}">@endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/public-tours.css') }}?v={{ filemtime(public_path('assets/public-tours.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/amenity-management.css') }}?v={{ filemtime(public_path('assets/admin/css/amenity-management.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/booking.css') }}?v={{ filemtime(public_path('assets/booking.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="public-site">
    <header class="public-header">
        <div class="public-container public-navigation">
            <a class="public-brand" href="{{ route('tours.index') }}">@if($companyProfile?->logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($companyProfile->logo_path) }}" alt="{{ $companyProfile->company_name }}" style="max-height:42px;max-width:180px;object-fit:contain">@else{{ $companyProfile?->company_name ?? config('app.name') }}@endif</a>
            <nav aria-label="Main navigation">
                <a href="{{ route('tours.index') }}">Explore tours</a>
                @auth<a href="{{ route('bookings.mine') }}">My bookings</a>@endauth
                <a class="public-nav-cta" href="{{ route('tours.index') }}#find-your-journey">Book a trip</a>
            </nav>
        </div>
    </header>

    <main class="public-container public-main">
        @yield('content')
    </main>

    <footer class="public-footer">
        <div class="public-container">
            <div>{{ $companyProfile?->company_name ?? config('app.name') }} · Explore journeys at your own pace.</div>
            @if($companyProfile?->address)<div>{{ $companyProfile->address }}</div>@endif
            <div class="d-flex flex-wrap gap-3">@if($companyProfile?->mobile_number)<a href="tel:{{ $companyProfile->mobile_number }}">{{ $companyProfile->mobile_number }}</a>@endif @if($companyProfile?->email)<a href="mailto:{{ $companyProfile->email }}">{{ $companyProfile->email }}</a>@endif</div>
            @if($companyProfile?->social_links)<div class="d-flex flex-wrap gap-3 mt-2">@foreach($companyProfile->social_links as $platform => $url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ ucfirst($platform) }}</a>@endforeach</div>@endif
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
