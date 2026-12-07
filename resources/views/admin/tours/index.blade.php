@extends('admin.layouts.app')

@section('title', 'Tour Management')
@section('page-title', 'Tour Management')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">JOURNEY OPERATIONS</span>
            <h2>All tours</h2>
            <p>Manage scheduled journeys, seat inventory and status transitions.</p>
        </div>
        <a class="btn btn-primary module-primary-button" href="{{ route('admin.tours.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Create new tour
        </a>
    </div>

    <section class="module-panel bus-list-panel">
        <form class="admin-filter-bar tour-filter-form" method="GET" action="{{ route('admin.tours.index') }}">
            <label class="bus-search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search tour or route..." aria-label="Search tours">
            </label>
            <select class="form-select" name="status" aria-label="Status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="bus_id" aria-label="Bus">
                <option value="">All buses</option>
                @foreach ($buses as $bus)
                    <option value="{{ $bus->id }}" @selected((string) ($filters['bus_id'] ?? '') === (string) $bus->id)>
                        {{ $bus->bus_name }} · {{ $bus->registration_number }}
                    </option>
                @endforeach
            </select>
            <input class="form-control" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="Journey date from">
            <input class="form-control" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="Journey date to">
            <button class="btn btn-primary bus-filter-button" type="submit">Filter</button>
        </form>

        <div class="table-responsive">
            <table class="table bus-table align-middle">
                <thead>
                    <tr>
                        <th>Tour</th><th>Bus</th><th>Route</th><th>Journey</th>
                        <th>Seats</th><th>Staff</th><th>Fare</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tours as $tour)
                        <tr>
                            <td><strong>{{ $tour->tour_name }}</strong><small class="d-block text-muted">{{ $tour->tour_code }}</small></td>
                            <td>{{ $tour->bus->bus_name }}<small class="d-block text-muted">{{ $tour->bus->registration_number }}</small></td>
                            <td>{{ $tour->source ?: '—' }} → {{ $tour->destination ?: '—' }}</td>
                            <td>{{ $tour->journey_date->format('d M Y') }}<small class="d-block text-muted">{{ substr($tour->departure_time, 0, 5) }} · {{ substr($tour->arrival_time, 0, 5) }}</small></td>
                            <td><strong>{{ $tour->available_seats_count }}</strong> available<small class="d-block text-muted">{{ $tour->booked_seats_count }} booked / {{ $tour->seat_inventories_count }} total</small></td>
                            <td>{{ $tour->primaryDriver?->name ?: '—' }}<small class="d-block text-muted">{{ $tour->conductor?->name ?: 'No conductor' }}</small></td>
                            <td>₹{{ number_format((float) $tour->base_price, 2) }}</td>
                            <td><span class="bus-status-badge status-{{ $tour->status }}"><span></span>{{ $statuses[$tour->status] ?? $tour->status }}</span></td>
                            <td>
                                <div class="bus-actions">
                                    <a class="bus-action-button" href="{{ route('admin.tours.show', $tour) }}" title="View"><i class="bi bi-eye"></i></a>
                                    <a class="bus-action-button" href="{{ route('admin.tours.edit', $tour) }}" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.tours.duplicate', $tour) }}">
                                        @csrf
                                        <button class="bus-action-button" type="submit" title="Duplicate"><i class="bi bi-copy"></i></button>
                                    </form>
                                    <a class="bus-action-button" href="{{ route('admin.tours.seats', $tour) }}" title="Manage seats"><i class="bi bi-grid-3x3-gap"></i></a>
                                    @if (! in_array($tour->status, ['cancelled', 'completed'], true))
                                        <form method="POST" action="{{ route('admin.tours.status', $tour) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="cancelled">
                                            <button class="bus-action-button action-danger" type="submit" title="Cancel" onclick="return confirm('Cancel this tour?')"><i class="bi bi-x-circle"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="bus-empty-state"><span><i class="bi bi-map"></i></span><strong>No tours found</strong><p>Create a tour or clear the selected filters.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tours->hasPages())
            <div class="bus-pagination"><span>Showing {{ $tours->firstItem() }}–{{ $tours->lastItem() }} of {{ $tours->total() }} tours</span>{{ $tours->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
