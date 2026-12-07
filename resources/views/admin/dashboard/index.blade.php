@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="dashboard-welcome">
        <div>
            <span class="dashboard-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Operations overview</span>
            <h2>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h2>
            <p>Your bus operations at a glance. Here’s the latest activity for today.</p>
        </div>
        <div class="dashboard-welcome-actions">
            <div class="today-chip"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ now()->format('l, M j, Y') }}</div>
            <a class="dashboard-primary-action" href="{{ route('admin.tours.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Create a tour</a>
        </div>
    </div>

    <section class="dashboard-section" aria-labelledby="statistics-title">
        <div class="section-heading">
            <div>
                <h2 id="statistics-title">System overview</h2>
                <p>Key totals from your operational data</p>
            </div>
        </div>
        <div class="statistics-grid">
            @foreach ([
                ['key' => 'buses', 'label' => 'Total Buses', 'icon' => 'bi-bus-front', 'tone' => 'tone-forest'],
                ['key' => 'tours', 'label' => 'Active Tours', 'icon' => 'bi-map', 'tone' => 'tone-sage'],
                ['key' => 'bookings', 'label' => 'Total Bookings', 'icon' => 'bi-ticket-perforated', 'tone' => 'tone-jade'],
                ['key' => 'agents', 'label' => 'Total Agents', 'icon' => 'bi-people', 'tone' => 'tone-brass'],
                ['key' => 'drivers', 'label' => 'Total Drivers', 'icon' => 'bi-person-vcard', 'tone' => 'tone-moss'],
                ['key' => 'conductors', 'label' => 'Total Conductors', 'icon' => 'bi-person-badge', 'tone' => 'tone-stone'],
            ] as $definition)
                @include('admin.components.stat-card', [
                    'stat' => array_merge($definition, $statistics[$definition['key']]),
                ])
            @endforeach
        </div>
    </section>

    <div class="dashboard-panels">
        <section class="dashboard-panel" aria-labelledby="booking-overview-title">
            <div class="panel-heading">
                <div>
                    <h2 id="booking-overview-title">Booking overview</h2>
                    <p>Booking activity and status</p>
                </div>
                <span class="panel-icon panel-icon-blue"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>
            </div>
            <div class="booking-summary-grid">
                @foreach ([
                    ['label' => "Today's bookings", 'value' => $bookingCounts['today'], 'available' => $bookingTodayAvailable, 'tone' => 'summary-blue'],
                    ['label' => 'Pending', 'value' => $bookingCounts['pending'], 'available' => $bookingStatusAvailable, 'tone' => 'summary-amber'],
                    ['label' => 'Confirmed', 'value' => $bookingCounts['confirmed'], 'available' => $bookingStatusAvailable, 'tone' => 'summary-green'],
                    ['label' => 'Cancelled', 'value' => $bookingCounts['cancelled'], 'available' => $bookingStatusAvailable, 'tone' => 'summary-red'],
                ] as $summary)
                    <div class="booking-summary-item">
                        <span class="summary-dot {{ $summary['tone'] }}" aria-hidden="true"></span>
                        <span class="summary-copy">
                            <strong>{{ number_format($summary['value']) }}</strong>
                            <small>{{ $summary['label'] }}</small>
                            <span class="data-caption">{{ $summary['available'] ? 'Live data' : 'Not available' }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
            @if (! $bookingAvailable)
                <p class="panel-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Booking data will appear when the booking module is implemented.</p>
            @elseif (! $bookingStatusAvailable || ! $bookingTodayAvailable)
                <p class="panel-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Some booking metrics are unavailable until the corresponding booking fields are implemented.</p>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="revenue-overview-title">
            <div class="panel-heading">
                <div>
                    <h2 id="revenue-overview-title">Revenue overview</h2>
                    <p>Successful payments only</p>
                </div>
                <span class="panel-icon panel-icon-green"><i class="bi bi-currency-exchange" aria-hidden="true"></i></span>
            </div>
            <div class="revenue-summary-grid">
                @foreach ([
                    ['label' => "Today's revenue", 'key' => 'today'],
                    ['label' => 'This month', 'key' => 'month'],
                    ['label' => 'Total revenue', 'key' => 'total'],
                ] as $item)
                    <div class="revenue-summary-item">
                        <small>{{ $item['label'] }}</small>
                        <strong>{{ number_format($revenue[$item['key']]['value'], 2) }}</strong>
                        <span class="data-caption">{{ $revenue[$item['key']]['available'] ? 'Payment records' : 'Payment module not available' }}</span>
                    </div>
                @endforeach
            </div>
            <p class="panel-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Revenue excludes pending, failed, and unconfirmed payments.</p>
        </section>
    </div>

    <section class="dashboard-panel recent-bookings-panel" aria-labelledby="recent-bookings-title">
        <div class="panel-heading">
            <div>
                <h2 id="recent-bookings-title">Recent bookings</h2>
                <p>Latest customer reservations</p>
            </div>
            <a class="dashboard-text-link" href="{{ route('admin.bookings.index') }}">View all bookings <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="table-responsive">
            <table class="table recent-bookings-table">
                <thead>
                    <tr>
                        <th scope="col">Booking ID</th>
                        <th scope="col">Customer Name</th>
                        <th scope="col">Journey</th>
                        <th scope="col">Travel Date</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Booking Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentBookings as $booking)
                        <tr>
                            <td class="booking-id">{{ $booking['id'] }}</td>
                            <td>{{ $booking['customer'] }}</td>
                            <td>{{ $booking['journey'] }}</td>
                            <td>{{ $booking['travel_date'] }}</td>
                            <td>{{ $booking['amount'] }}</td>
                            <td><span class="status-badge status-{{ $booking['status_class'] }}">{{ $booking['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-bookings" colspan="6">
                                <span class="empty-bookings-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                                <strong>No bookings yet</strong>
                                <small>{{ $bookingAvailable ? 'New bookings will appear here.' : 'The booking module has not been implemented yet.' }}</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="quick-actions-section" aria-labelledby="quick-actions-title">
        <div class="section-heading">
            <div>
                <h2 id="quick-actions-title">Quick actions</h2>
                <p>Common tasks for your operations team</p>
            </div>
        </div>
        <div class="quick-actions-grid">
            @foreach ([
                ['label' => 'Add New Bus', 'icon' => 'bi-bus-front', 'tone' => 'tone-forest', 'url' => route('admin.buses.create')],
                ['label' => 'Create New Tour', 'icon' => 'bi-map', 'tone' => 'tone-sage', 'url' => route('admin.tours.create')],
                ['label' => 'Manage Bookings', 'icon' => 'bi-ticket-perforated', 'tone' => 'tone-jade', 'url' => route('admin.bookings.index')],
                ['label' => 'Payment providers', 'icon' => 'bi-credit-card', 'tone' => 'tone-brass', 'url' => route('admin.payment-gateways.index')],
                ['label' => 'Company profile', 'icon' => 'bi-building', 'tone' => 'tone-moss', 'url' => route('admin.company-profile.edit')],
            ] as $action)
                <a class="quick-action-card" href="{{ $action['url'] }}">
                    <span class="stat-card-icon {{ $action['tone'] }}"><i class="bi {{ $action['icon'] }}" aria-hidden="true"></i></span>
                    <span class="quick-action-copy">
                        <strong>{{ $action['label'] }}</strong>
                        <small>Open module</small>
                    </span>
                    <i class="bi bi-arrow-up-right quick-action-arrow" aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    </section>
@endsection
