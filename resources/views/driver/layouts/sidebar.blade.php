<aside class="admin-sidebar" id="adminSidebar" aria-label="Driver navigation">
    <div class="sidebar-brand"><a class="sidebar-brand-link" href="{{ route('driver.dashboard') }}"><span class="brand-mark"><i class="bi bi-bus-front-fill"></i></span><span class="sidebar-brand-copy"><strong>Transit<span>Flow</span></strong><small>DRIVER PORTAL</small></span></a><button class="sidebar-collapse-toggle" id="sidebarCollapseToggle" type="button" aria-label="Collapse navigation" aria-expanded="true"><i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i></button></div>
    <div class="sidebar-section-label">WORKSPACE</div>
    <nav class="sidebar-navigation">
        <a class="sidebar-link {{ request()->routeIs('driver.dashboard') ? 'active' : '' }}" href="{{ route('driver.dashboard') }}"><i class="bi bi-grid-1x2-fill"></i><span class="sidebar-link-label">Dashboard</span></a>
        <div class="sidebar-section-label sidebar-section-modules">MY WORK</div>
        <a class="sidebar-link {{ request()->routeIs('driver.tours.*') ? 'active' : '' }}" href="{{ route('driver.tours.index') }}"><i class="bi bi-map"></i><span class="sidebar-link-label">My Tours</span></a>
        <a class="sidebar-link {{ request()->routeIs('driver.profile') ? 'active' : '' }}" href="{{ route('driver.profile') }}"><i class="bi bi-person-circle"></i><span class="sidebar-link-label">My Profile</span></a>
    </nav>
    <div class="sidebar-bottom"><span class="sidebar-bottom-icon"><i class="bi bi-person-vcard"></i></span><span class="sidebar-bottom-copy"><strong>Driver</strong></span><span class="online-indicator" aria-label="Account active"></span></div>
</aside>
