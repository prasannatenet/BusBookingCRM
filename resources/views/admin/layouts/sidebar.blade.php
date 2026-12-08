<aside class="admin-sidebar" id="adminSidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
        <a class="sidebar-brand-link" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark"><i class="bi bi-bus-front-fill"></i></span>
            <span class="sidebar-brand-copy">
                <strong>Transit<span>Flow</span></strong>
                <small>OPERATIONS</small>
            </span>
        </a>
        <button class="sidebar-collapse-toggle" id="sidebarCollapseToggle" type="button" aria-label="Collapse navigation" aria-expanded="true">
            <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
        </button>
    </div>

    <div class="sidebar-section-label">WORKSPACE</div>
    <nav class="sidebar-navigation">
        <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
            <span class="sidebar-link-label">Dashboard</span>
        </a>

        <div class="sidebar-section-label sidebar-section-modules">MANAGEMENT</div>
        <div class="sidebar-group {{ request()->routeIs('admin.buses.*') || request()->routeIs('admin.seat-layouts.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.buses.*') || request()->routeIs('admin.seat-layouts.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.buses.*') || request()->routeIs('admin.seat-layouts.*') ? 'true' : 'false' }}" aria-controls="busManagementMenu" data-sidebar-dropdown-toggle>
                <i class="bi bi-bus-front" aria-hidden="true"></i>
                <span class="sidebar-link-label">Bus Management</span>
                <i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i>
            </button>
            <div class="sidebar-submenu" id="busManagementMenu">
                <a class="sidebar-sub-link {{ request()->routeIs('admin.buses.index') ? 'active' : '' }}" href="{{ route('admin.buses.index') }}">
                    <i class="bi bi-list-ul" aria-hidden="true"></i>
                    <span>All Buses</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.buses.create') ? 'active' : '' }}" href="{{ route('admin.buses.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add New Bus</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.seat-layouts.*') || request()->routeIs('admin.buses.seat-layouts.*') ? 'active' : '' }}" href="{{ route('admin.seat-layouts.index') }}">
                    <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                    <span>Seat Layout Management</span>
                </a>
            </div>
        </div>

        <div class="sidebar-group {{ request()->routeIs('admin.bookings.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.bookings.*') ? 'true' : 'false' }}" aria-controls="bookingManagementMenu" data-sidebar-dropdown-toggle><i class="bi bi-ticket-perforated" aria-hidden="true"></i><span class="sidebar-link-label">Booking Management</span><i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i></button>
            <div class="sidebar-submenu" id="bookingManagementMenu"><a class="sidebar-sub-link {{ request()->routeIs('admin.bookings.index') ? 'active' : '' }}" href="{{ route('admin.bookings.index') }}"><i class="bi bi-list-ul"></i><span>All bookings</span></a><a class="sidebar-sub-link" href="{{ route('admin.bookings.index', ['status' => 'awaiting_payment']) }}"><i class="bi bi-hourglass-split"></i><span>Pending bookings</span></a><a class="sidebar-sub-link" href="{{ route('admin.bookings.index', ['status' => 'confirmed']) }}"><i class="bi bi-check-circle"></i><span>Confirmed bookings</span></a><a class="sidebar-sub-link" href="{{ route('admin.bookings.create') }}"><i class="bi bi-plus-lg"></i><span>Offline booking</span></a></div>
        </div>

        <div class="sidebar-group {{ request()->routeIs('admin.email-management.*', 'admin.email-templates.*', 'admin.email-logs.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.email-management.*', 'admin.email-templates.*', 'admin.email-logs.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.email-management.*', 'admin.email-templates.*', 'admin.email-logs.*') ? 'true' : 'false' }}" aria-controls="emailManagementMenu" data-sidebar-dropdown-toggle>
                <i class="bi bi-envelope-paper" aria-hidden="true"></i><span class="sidebar-link-label">Email Management</span><i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i>
            </button>
            <div class="sidebar-submenu" id="emailManagementMenu">
                <a class="sidebar-sub-link {{ request()->routeIs('admin.email-management.index') ? 'active' : '' }}" href="{{ route('admin.email-management.index') }}"><i class="bi bi-speedometer2"></i><span>Email Dashboard</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.email-management.smtp*') ? 'active' : '' }}" href="{{ route('admin.email-management.smtp') }}"><i class="bi bi-server"></i><span>SMTP Configuration</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.email-templates.*') ? 'active' : '' }}" href="{{ route('admin.email-templates.index') }}"><i class="bi bi-file-earmark-text"></i><span>Email Templates</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.email-logs.*') ? 'active' : '' }}" href="{{ route('admin.email-logs.index') }}"><i class="bi bi-journal-text"></i><span>Email Logs</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.email-management.settings*') ? 'active' : '' }}" href="{{ route('admin.email-management.settings') }}"><i class="bi bi-toggles"></i><span>Automated Email Settings</span></a>
            </div>
        </div>

        <div class="sidebar-group {{ request()->routeIs('admin.payment-gateways.*', 'admin.payment-transactions.*', 'admin.payment-webhooks.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.payment-gateways.*', 'admin.payment-transactions.*', 'admin.payment-webhooks.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.payment-gateways.*', 'admin.payment-transactions.*', 'admin.payment-webhooks.*') ? 'true' : 'false' }}" aria-controls="paymentManagementMenu" data-sidebar-dropdown-toggle><i class="bi bi-credit-card-2-front" aria-hidden="true"></i><span class="sidebar-link-label">Payment Management</span><i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i></button>
            <div class="sidebar-submenu" id="paymentManagementMenu"><a class="sidebar-sub-link {{ request()->routeIs('admin.payment-gateways.*') ? 'active' : '' }}" href="{{ route('admin.payment-gateways.index') }}"><i class="bi bi-wallet2"></i><span>Payment gateways</span></a><a class="sidebar-sub-link {{ request()->routeIs('admin.payment-transactions.*') ? 'active' : '' }}" href="{{ route('admin.payment-transactions.index') }}"><i class="bi bi-receipt"></i><span>Transactions</span></a><a class="sidebar-sub-link {{ request()->routeIs('admin.payment-webhooks.*') ? 'active' : '' }}" href="{{ route('admin.payment-webhooks.index') }}"><i class="bi bi-shield-check"></i><span>Webhook logs</span></a></div>
        </div>

        <div class="sidebar-group {{ request()->routeIs('admin.tours.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.tours.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.tours.*') ? 'true' : 'false' }}" aria-controls="tourManagementMenu" data-sidebar-dropdown-toggle>
                <i class="bi bi-map" aria-hidden="true"></i>
                <span class="sidebar-link-label">Tour Management</span>
                <i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i>
            </button>
            <div class="sidebar-submenu" id="tourManagementMenu">
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.index') ? 'active' : '' }}" href="{{ route('admin.tours.index') }}">
                    <i class="bi bi-list-ul" aria-hidden="true"></i>
                    <span>All Tours</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.create') ? 'active' : '' }}" href="{{ route('admin.tours.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Create New Tour</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.upcoming') ? 'active' : '' }}" href="{{ route('admin.tours.upcoming') }}">
                    <i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Upcoming Tours</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.today') ? 'active' : '' }}" href="{{ route('admin.tours.today') }}">
                    <i class="bi bi-calendar2-day" aria-hidden="true"></i><span>Today's Tours</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.ongoing') ? 'active' : '' }}" href="{{ route('admin.tours.ongoing') }}">
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Ongoing Tours</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.completed') ? 'active' : '' }}" href="{{ route('admin.tours.completed') }}">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i><span>Completed Tours</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.tours.cancelled') ? 'active' : '' }}" href="{{ route('admin.tours.cancelled') }}">
                    <i class="bi bi-x-circle" aria-hidden="true"></i><span>Cancelled Tours</span>
                </a>
            </div>
        </div>

        <div class="sidebar-group {{ request()->routeIs('admin.amenities.*', 'admin.amenity-categories.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.amenities.*', 'admin.amenity-categories.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.amenities.*', 'admin.amenity-categories.*') ? 'true' : 'false' }}" aria-controls="amenitiesManagementMenu" data-sidebar-dropdown-toggle>
                <i class="bi bi-stars" aria-hidden="true"></i>
                <span class="sidebar-link-label">Amenities Management</span>
                <i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i>
            </button>
            <div class="sidebar-submenu" id="amenitiesManagementMenu">
                <a class="sidebar-sub-link {{ request()->routeIs('admin.amenities.index', 'admin.amenities.show', 'admin.amenities.edit') ? 'active' : '' }}" href="{{ route('admin.amenities.index') }}">
                    <i class="bi bi-list-ul" aria-hidden="true"></i><span>All Amenities</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.amenities.create') ? 'active' : '' }}" href="{{ route('admin.amenities.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add New Amenity</span>
                </a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.amenity-categories.*') ? 'active' : '' }}" href="{{ route('admin.amenity-categories.index') }}">
                    <i class="bi bi-folder2-open" aria-hidden="true"></i><span>Amenity Categories</span>
                </a>
            </div>
        </div>

        @foreach ([
            ['Agent Management', 'bi-people'],
            ['Conductor Management', 'bi-person-badge'],
            ['GPS Tracking', 'bi-geo-alt'],
            ['Reports', 'bi-bar-chart'],
        ] as [$label, $icon])
            <span class="sidebar-link sidebar-link-disabled" aria-disabled="true" tabindex="-1" title="{{ $label }} - Coming Soon">
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                <span class="sidebar-link-label">{{ $label }}</span>
                <span class="coming-soon-badge">Soon</span>
            </span>
        @endforeach
        <div class="sidebar-group {{ request()->routeIs('admin.drivers.*', 'admin.driver-documents.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.drivers.*', 'admin.driver-documents.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.drivers.*', 'admin.driver-documents.*') ? 'true' : 'false' }}" aria-controls="driverManagementMenu" data-sidebar-dropdown-toggle>
                <i class="bi bi-person-vcard" aria-hidden="true"></i><span class="sidebar-link-label">Driver Management</span><i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i>
            </button>
            <div class="sidebar-submenu" id="driverManagementMenu">
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.index', 'admin.drivers.show', 'admin.drivers.edit') ? 'active' : '' }}" href="{{ route('admin.drivers.index') }}"><i class="bi bi-list-ul"></i><span>All Drivers</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.create') ? 'active' : '' }}" href="{{ route('admin.drivers.create') }}"><i class="bi bi-plus-lg"></i><span>Add New Driver</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.assignments') ? 'active' : '' }}" href="{{ route('admin.drivers.assignments') }}"><i class="bi bi-person-lines-fill"></i><span>Driver Assignments</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.availability') ? 'active' : '' }}" href="{{ route('admin.drivers.availability') }}"><i class="bi bi-calendar2-check"></i><span>Driver Availability</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.documents*', 'admin.driver-documents.*') ? 'active' : '' }}" href="{{ route('admin.drivers.index') }}"><i class="bi bi-file-earmark-lock"></i><span>Driver Documents</span></a>
                <a class="sidebar-sub-link {{ request()->routeIs('admin.drivers.reports') ? 'active' : '' }}" href="{{ route('admin.drivers.reports') }}"><i class="bi bi-bar-chart"></i><span>Driver Reports</span></a>
            </div>
        </div>
        <div class="sidebar-group {{ request()->routeIs('admin.agents.*') ? 'open' : '' }}" data-sidebar-dropdown>
            <button class="sidebar-link sidebar-dropdown-toggle {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}" type="button" aria-expanded="{{ request()->routeIs('admin.agents.*') ? 'true' : 'false' }}" aria-controls="agentManagementMenu" data-sidebar-dropdown-toggle><i class="bi bi-person-badge" aria-hidden="true"></i><span class="sidebar-link-label">Agent Management</span><i class="bi bi-chevron-down sidebar-dropdown-chevron" aria-hidden="true"></i></button>
            <div class="sidebar-submenu" id="agentManagementMenu">
                <a class="sidebar-sub-link" href="{{ route('admin.agents.index') }}"><i class="bi bi-list-ul"></i><span>All Agents</span></a>
                <a class="sidebar-sub-link" href="{{ route('admin.agents.create') }}"><i class="bi bi-plus-lg"></i><span>Add New Agent</span></a>
                <a class="sidebar-sub-link" href="{{ route('admin.agents.cities') }}"><i class="bi bi-geo-alt"></i><span>City Assignments</span></a>
            </div>
        </div>
        <a class="sidebar-link {{ request()->routeIs('admin.company-profile.*') ? 'active' : '' }}" href="{{ route('admin.company-profile.edit') }}">
            <i class="bi bi-gear" aria-hidden="true"></i>
            <span class="sidebar-link-label">Company Profile</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <span class="sidebar-bottom-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
        <span class="sidebar-bottom-copy">
            <strong>Admin</strong>
            {{-- <small>Full system access</small> --}}
        </span>
        <span class="online-indicator" aria-label="Account active"></span>
    </div>
</aside>
