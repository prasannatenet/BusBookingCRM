<aside class="admin-sidebar" id="adminSidebar" aria-label="Agent navigation">
    <div class="sidebar-brand"><a class="sidebar-brand-link" href="{{ route('agent.dashboard') }}"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span><span class="sidebar-brand-copy"><strong>Transit<span>Flow</span></strong><small>AGENT PORTAL</small></span></a><button class="sidebar-collapse-toggle" id="sidebarCollapseToggle" type="button" aria-label="Collapse navigation" aria-expanded="true"><i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i></button></div>
    <div class="sidebar-section-label">WORKSPACE</div>
    <nav class="sidebar-navigation">
        <a class="sidebar-link {{ request()->routeIs('agent.dashboard') ? 'active' : '' }}" href="{{ route('agent.dashboard') }}"><i class="bi bi-grid-1x2-fill"></i><span class="sidebar-link-label">Dashboard</span></a>
        <div class="sidebar-section-label sidebar-section-modules">BOOKING DESK</div>
        <a class="sidebar-link {{ request()->routeIs('agent.tours.*') ? 'active' : '' }}" href="{{ route('agent.tours.index') }}"><i class="bi bi-map"></i><span class="sidebar-link-label">Available Tours</span></a>
        <a class="sidebar-link {{ request()->routeIs('agent.bookings.create', 'agent.bookings.store') ? 'active' : '' }}" href="{{ route('agent.bookings.create') }}"><i class="bi bi-plus-circle"></i><span class="sidebar-link-label">Create Booking</span></a>
        <a class="sidebar-link {{ request()->routeIs('agent.bookings.index') ? 'active' : '' }}" href="{{ route('agent.bookings.index') }}"><i class="bi bi-ticket-perforated"></i><span class="sidebar-link-label">My Bookings</span></a>
        <div class="sidebar-section-label sidebar-section-modules">ACCOUNT</div>
        <a class="sidebar-link {{ request()->routeIs('agent.commissions.*') ? 'active' : '' }}" href="{{ route('agent.commissions.index') }}"><i class="bi bi-currency-rupee"></i><span class="sidebar-link-label">Commissions</span></a>
        <a class="sidebar-link {{ request()->routeIs('agent.cities.*') ? 'active' : '' }}" href="{{ route('agent.cities.index') }}"><i class="bi bi-geo-alt"></i><span class="sidebar-link-label">Assigned Cities</span></a>
    </nav>
    <div class="sidebar-bottom"><span class="sidebar-bottom-icon"><i class="bi bi-person-badge"></i></span><span class="sidebar-bottom-copy"><strong>Agent</strong></span><span class="online-indicator" aria-label="Account active"></span></div>
</aside>
