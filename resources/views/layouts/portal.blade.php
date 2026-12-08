<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin-data-tables.css') }}?v={{ filemtime(public_path('assets/admin/css/admin-data-tables.css')) }}" rel="stylesheet">
    <style>.agent-card,.driver-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-card)}.driver-action{min-height:48px}</style>
    @stack('styles')
</head>
<body class="admin-body">
    <div class="admin-shell">
        @yield('portal-sidebar')
        <button class="sidebar-backdrop" id="sidebarBackdrop" type="button" aria-label="Close navigation"></button>
        <div class="admin-main-column">
            <header class="admin-header">
                <div class="header-left">
                    <button class="mobile-sidebar-toggle" id="mobileSidebarToggle" type="button" aria-label="Open navigation" aria-controls="adminSidebar" aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i></button>
                    <div class="page-context">
                        <h1>@yield('page-title', 'Dashboard')</h1>
                        <nav aria-label="Breadcrumb"><ol class="breadcrumb-list"><li><a href="@yield('portal-home')">Home</a></li><li aria-hidden="true"><i class="bi bi-chevron-right"></i></li><li aria-current="page">@yield('page-title', 'Dashboard')</li></ol></nav>
                    </div>
                </div>
                <div class="header-actions">
                    <div class="profile-menu">
                        <button class="profile-trigger" id="profileMenuToggle" type="button" aria-expanded="false" aria-controls="profileDropdown">
                            <span class="profile-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="profile-summary"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                            <i class="bi bi-chevron-down profile-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="profile-dropdown" id="profileDropdown" hidden>
                            <div class="profile-dropdown-heading"><strong>{{ auth()->user()->name }}</strong><small>@yield('portal-label')</small></div>
                            <form method="POST" action="@yield('portal-logout')">@csrf<button class="profile-logout" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button></form>
                        </div>
                    </div>
                </div>
            </header>
            <main class="admin-content">
                @if (session('success'))<div class="alert alert-success admin-flash" role="status">{{ session('success') }}</div>@endif
                @if ($errors->any())<div class="alert alert-danger admin-flash" role="alert">{{ $errors->first() }}</div>@endif
                @yield('content')
            </main>
            <footer class="admin-dashboard-footer" aria-label="Dashboard footer"><span>Powered by</span><img src="{{ asset('assets/img/TENETi.COM-2024-Logo (1).webp') }}" alt="TENETi.COM" loading="lazy"></footer>
        </div>
    </div>
    <script src="{{ asset('assets/admin/js/admin.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
