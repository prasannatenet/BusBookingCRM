@extends('admin.layouts.app')

@section('title', 'Bus Management')
@section('page-title', 'Bus Management')

@section('content')
    <div class="module-page-heading">
        <div>
            <span class="module-eyebrow">FLEET OPERATIONS</span>
            <h2>All buses</h2>
            <p>Manage your fleet, staff assignments and permanent seat layouts.</p>
        </div>
        <a class="btn btn-primary module-primary-button" href="{{ route('admin.buses.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Add new bus
        </a>
    </div>

    <section class="module-panel bus-list-panel">
        <form class="admin-filter-bar bus-filter-form" method="GET" action="{{ route('admin.buses.index') }}">
            <label class="bus-search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search bus, registration or operator..." aria-label="Search buses">
            </label>
            <select class="form-select" name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="bus_type" aria-label="Filter by bus type">
                <option value="">All bus types</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['bus_type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach ($categories as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary bus-filter-button" type="submit">Filter</button>
            @if ($filters !== [])
                <a class="bus-clear-filter" href="{{ route('admin.buses.index') }}">Clear</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table bus-table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Bus</th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'registration_number', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc']) }}">Registration</a></th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'bus_type', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc']) }}">Type</a></th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'total_seats', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc']) }}">Capacity</a></th>
                        <th scope="col">AC</th>
                        <th scope="col">Assigned staff</th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'status', 'direction' => ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc']) }}">Status</a></th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($buses as $bus)
                        <tr>
                            <td>
                                <div class="bus-identity">
                                    @if ($bus->main_image)
                                        <img class="bus-thumbnail" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($bus->main_image) }}" alt="{{ $bus->bus_name }}">
                                    @else
                                        <span class="bus-thumbnail-placeholder"><i class="bi bi-bus-front" aria-hidden="true"></i></span>
                                    @endif
                                    <span class="bus-identity-copy">
                                        <a href="{{ route('admin.buses.show', $bus) }}">{{ $bus->bus_name }}</a>
                                        <small>{{ $bus->operator_name }}</small>
                                    </span>
                                </div>
                            </td>
                            <td class="bus-registration">{{ $bus->registration_number }}</td>
                            <td>{{ config('buses.types.'.$bus->bus_type, $bus->bus_type) }}</td>
                            <td>
                                <span class="capacity-value">{{ $bus->total_seats }} seats</span>
                                <small class="capacity-subvalue">{{ $bus->total_berths }} berths</small>
                            </td>
                            <td>
                                <span class="bus-category-label">{{ in_array('ac', $bus->categories, true) || in_array('ac_sleeper', $bus->categories, true) ? 'AC' : 'Non-AC' }}</span>
                            </td>
                            <td>
                                <span class="assigned-staff">{{ $bus->primaryDriver?->name ?? '—' }}</span>
                                <small class="capacity-subvalue">Driver · {{ $bus->conductor?->name ?? 'No conductor' }}</small>
                            </td>
                            <td>
                                <span class="bus-status-badge status-{{ $bus->status }}">
                                    <span></span>{{ config('buses.statuses.'.$bus->status, $bus->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="bus-actions">
                                    <a class="bus-action-button" href="{{ route('admin.buses.show', $bus) }}" aria-label="View {{ $bus->bus_name }}" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                    <a class="bus-action-button" href="{{ route('admin.buses.edit', $bus) }}" aria-label="Edit {{ $bus->bus_name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <a class="bus-action-button" href="{{ route('admin.buses.seat-layouts.edit', $bus) }}" aria-label="Manage seat layout for {{ $bus->bus_name }}" title="Manage seat layout"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></a>
                                    @if ($bus->status === 'active')
                                        <form method="POST" action="{{ route('admin.buses.status', $bus) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="inactive">
                                            <button class="bus-action-button action-warning" type="submit" aria-label="Deactivate {{ $bus->bus_name }}" title="Deactivate"><i class="bi bi-pause-circle" aria-hidden="true"></i></button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.buses.status', $bus) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button class="bus-action-button action-success" type="submit" aria-label="Activate {{ $bus->bus_name }}" title="Activate"><i class="bi bi-play-circle" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                    <button
                                        class="bus-action-button action-danger"
                                        type="button"
                                        data-delete-bus
                                        data-action="{{ route('admin.buses.destroy', $bus) }}"
                                        data-name="{{ $bus->bus_name }}"
                                        aria-label="Delete {{ $bus->bus_name }}"
                                        title="Delete"
                                    ><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="bus-empty-state">
                                    <span><i class="bi bi-bus-front" aria-hidden="true"></i></span>
                                    <strong>{{ $filters === [] ? 'Your fleet is ready to grow' : 'No buses match these filters' }}</strong>
                                    <p>{{ $filters === [] ? 'Add your first bus to start building your fleet.' : 'Try a different search or clear the selected filters.' }}</p>
                                    @if ($filters === [])
                                        <a class="btn btn-primary module-primary-button" href="{{ route('admin.buses.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add new bus</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($buses->hasPages() || $buses->total() > 0)
            <div class="bus-pagination">
                <span>Showing {{ $buses->firstItem() }}–{{ $buses->lastItem() }} of {{ $buses->total() }} buses</span>
                {{ $buses->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>

    <dialog class="bus-delete-dialog" id="deleteBusDialog">
        <form method="POST" id="deleteBusForm">
            @csrf
            @method('DELETE')
            <span class="delete-dialog-icon"><i class="bi bi-trash3" aria-hidden="true"></i></span>
            <h2>Delete bus?</h2>
            <p>This will permanently delete <strong id="deleteBusName"></strong> and its saved seat layouts. This action cannot be undone.</p>
            <div class="delete-dialog-actions">
                <button class="btn btn-light" type="button" data-close-delete>Cancel</button>
                <button class="btn btn-danger" type="submit">Delete bus</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('assets/admin/js/bus-management.js') }}" defer></script>
@endpush
