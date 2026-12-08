<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ $companyProfile?->company_name ?? config('app.name') }} Admin</title>
    @if($companyProfile?->favicon_path)<link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($companyProfile->favicon_path) }}">@endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
    @if (request()->routeIs('admin.bookings.*'))<link href="{{ asset('assets/booking.css') }}?v={{ filemtime(public_path('assets/booking.css')) }}" rel="stylesheet">@endif
    @if (request()->routeIs('admin.buses.*') || request()->routeIs('admin.seat-layouts.*'))
        <link href="{{ asset('assets/admin/css/bus-management.css') }}?v={{ filemtime(public_path('assets/admin/css/bus-management.css')) }}" rel="stylesheet">
    @endif
    @if (request()->routeIs('admin.tours.*'))
        <link href="{{ asset('assets/admin/css/tour-management.css') }}?v={{ filemtime(public_path('assets/admin/css/tour-management.css')) }}" rel="stylesheet">
    @endif
    @if (request()->routeIs('admin.amenities.*') || request()->routeIs('admin.amenity-categories.*') || request()->routeIs('admin.buses.*') || request()->routeIs('admin.tours.*'))
        <link href="{{ asset('assets/admin/css/amenity-management.css') }}?v={{ filemtime(public_path('assets/admin/css/amenity-management.css')) }}" rel="stylesheet">
    @endif
    @if (request()->routeIs('admin.payment-gateways.*') || request()->routeIs('admin.payment-transactions.*') || request()->routeIs('admin.payment-webhooks.*'))
        <link href="{{ asset('assets/admin/css/payment-management.css') }}?v={{ filemtime(public_path('assets/admin/css/payment-management.css')) }}" rel="stylesheet">
    @endif
    <link href="{{ asset('assets/admin/css/admin-data-tables.css') }}?v={{ filemtime(public_path('assets/admin/css/admin-data-tables.css')) }}" rel="stylesheet">
</head>
<body class="admin-body">
    <div class="admin-shell">
        @include('admin.layouts.sidebar')
        <button class="sidebar-backdrop" id="sidebarBackdrop" type="button" aria-label="Close navigation"></button>

        <div class="admin-main-column">
            @include('admin.layouts.header')

            <main class="admin-content">
                @if (session('success'))
                    <div class="alert alert-success admin-flash" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger admin-flash" role="alert">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>

            <footer class="admin-dashboard-footer" aria-label="Dashboard footer">
                <span>Powered by</span>
                <img src="{{ asset('assets/img/TENETi.COM-2024-Logo (1).webp') }}" alt="TENETi.COM" loading="lazy">
            </footer>
        </div>
    </div>
    <script src="{{ asset('assets/admin/js/admin.js') }}" defer></script>
    @if (request()->routeIs('admin.amenities.*') || request()->routeIs('admin.amenity-categories.*') || request()->routeIs('admin.buses.*') || request()->routeIs('admin.tours.*'))
        <script src="{{ asset('assets/admin/js/amenity-management.js') }}" defer></script>
    @endif
    @stack('scripts')
</body>
</html>
