@extends('admin.layouts.app')

@section('title', 'Tour Seat Inventory')
@section('page-title', 'Tour Seat Inventory')

@section('content')
    <div class="module-page-heading">
        <div><span class="module-eyebrow">{{ $tour->tour_code }}</span><h2>{{ $tour->tour_name }} — Seat Inventory</h2><p>{{ $tour->bus->bus_name }} · Independent tour snapshot</p></div>
        <a class="btn btn-light" href="{{ route('admin.tours.show', $tour) }}"><i class="bi bi-arrow-left"></i> Tour details</a>
    </div>
    <section class="module-panel">
        <div class="tour-seat-grid">
            @forelse ($tour->seatInventories->sortBy(['deck_number', 'seat_number']) as $seat)
                <div class="tour-seat-card status-seat-{{ str_replace('_', '-', $seat->availability_status) }}">
                    <strong>{{ $seat->seat_number }}</strong>
                    <span>{{ config('buses.seat_types.'.$seat->seat_type, $seat->seat_type) }}</span>
                    <small>Deck {{ $seat->deck_number }} · {{ ucfirst(str_replace('_', ' ', $seat->gender_restriction)) }}</small>
                    <form method="POST" action="{{ route('admin.tours.seats.update', [$tour, $seat]) }}">
                        @csrf @method('PATCH')
                        <select class="form-select form-select-sm" name="availability_status" onchange="this.form.submit()">
                            @foreach (['available' => 'Available', 'temporarily_blocked' => 'Temporarily Blocked', 'booked' => 'Booked', 'admin_blocked' => 'Admin Blocked', 'reserved' => 'Reserved'] as $value => $label)
                                <option value="{{ $value }}" @selected($seat->availability_status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @empty
                <div class="bus-empty-state"><span><i class="bi bi-grid-3x3-gap"></i></span><strong>No seat inventory was generated</strong><p>Edit the tour and save it again after assigning a bus layout.</p></div>
            @endforelse
        </div>
    </section>
@endsection
