<header class="admin-header">
    <div class="header-left">
        <button class="mobile-sidebar-toggle" id="mobileSidebarToggle" type="button" aria-label="Open navigation" aria-controls="adminSidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <div class="page-context">
            <h1>@yield('page-title', 'Dashboard')</h1>
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb-list">
                    <li><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
                    <li aria-current="page">@yield('page-title', 'Dashboard')</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="header-actions">
        <button class="notification-button" type="button" aria-label="Notifications (placeholder)" title="Notifications">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <span class="notification-dot" aria-hidden="true"></span>
        </button>

        <div class="profile-menu">
            <button class="profile-trigger" id="profileMenuToggle" type="button" aria-expanded="false" aria-controls="profileDropdown">
                <span class="profile-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="profile-summary">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </span>
                <i class="bi bi-chevron-down profile-chevron" aria-hidden="true"></i>
            </button>
            <div class="profile-dropdown" id="profileDropdown" hidden>
                <div class="profile-dropdown-heading">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="profile-logout" type="submit">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
