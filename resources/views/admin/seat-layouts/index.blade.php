@extends('admin.layouts.app')

@section('title', 'Seat Layout Management')
@section('page-title', 'Seat Layout Management')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">FLEET OPERATIONS</span>
            <h2>Seat layout management</h2>
            <p>Design each bus's permanent physical floor plan by deck.</p>
        </div>
        <a class="btn btn-primary module-primary-button" href="{{ route('admin.buses.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add new bus</a>
    </div>

    <section class="module-panel bus-list-panel">
        <div class="table-responsive">
            <table class="table bus-table align-middle">
                <thead><tr><th>Bus</th><th>Registration</th><th>Decks</th><th>Capacity</th><th>Saved layouts</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse ($buses as $bus)
                        <tr>
                            <td><div class="bus-identity"><span class="bus-thumbnail-placeholder"><i class="bi bi-bus-front" aria-hidden="true"></i></span><span class="bus-identity-copy"><a href="{{ route('admin.buses.show', $bus) }}">{{ $bus->bus_name }}</a><small>{{ config('buses.types.'.$bus->bus_type) }}</small></span></div></td>
                            <td class="bus-registration">{{ $bus->registration_number }}</td>
                            <td>{{ $bus->total_decks }}</td>
                            <td>{{ $bus->total_seats }} seats · {{ $bus->total_berths }} berths</td>
                            <td>{{ $bus->seat_layouts_count }} / {{ $bus->total_decks }}</td>
                            <td><span class="bus-status-badge status-{{ $bus->status }}"><span></span>{{ config('buses.statuses.'.$bus->status) }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.buses.seat-layouts.edit', $bus) }}">{{ $bus->seat_layouts_count ? 'Edit layout' : 'Build layout' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="bus-empty-state"><span><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span><strong>No buses to configure</strong><p>Create a bus before designing its physical seat layout.</p><a class="btn btn-primary module-primary-button" href="{{ route('admin.buses.create') }}">Add your first bus</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($buses->hasPages())
            <div class="bus-pagination"><span>{{ $buses->total() }} buses</span>{{ $buses->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
