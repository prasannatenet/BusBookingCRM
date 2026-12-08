@extends('admin.layouts.app')
@section('title', 'Create offline booking')
@section('content')
<div class="admin-page-heading"><div><span class="admin-eyebrow">WALK-IN SALES</span><h1>Create offline booking</h1></div></div>
<form class="admin-detail-card" method="post" action="{{ route('admin.bookings.store') }}">
    @csrf
    <label>Tour
        <select name="tour_id" id="tour-select" required>
            <option value="">Choose tour</option>
            @foreach($tours as $tour)
                <option value="{{ $tour->id }}" data-base="{{ (float) $tour->base_price }}" data-deposit="{{ (float) $tour->online_payment_percentage }}" data-seats="{{ $tour->seatInventories->where('availability_status', 'available')->map(fn ($seat) => $seat->id.'|'.$seat->seat_number.'|'.($seat->price ?? $tour->base_price))->implode(',') }}">{{ $tour->tour_name }} · {{ $tour->departure_date->format('d M Y') }}</option>
            @endforeach
        </select>
    </label>
    <label>Available seats<select name="seat_selection[]" id="seat-select" multiple required></select></label>
    <label>Customer name<input name="customer_name" required></label>
    <label>Email<input type="email" name="customer_email" required></label>
    <label>Phone<input name="customer_phone" required></label>
    <div id="passenger-fields"></div>
    <div id="advance-preview" class="panel-note mb-3">Choose a tour and seats to calculate the required advance.</div>
    <button class="admin-button">Create booking and collect advance</button>
</form>
<script>
const tourSelect = document.getElementById('tour-select');
const seatSelect = document.getElementById('seat-select');
const passengerFields = document.getElementById('passenger-fields');
const advancePreview = document.getElementById('advance-preview');

function updateAdvancePreview() {
    const selected = [...seatSelect.selectedOptions];
    const selectedTour = tourSelect.selectedOptions[0];
    if (!selectedTour?.dataset.deposit || selected.length === 0) {
        advancePreview.textContent = 'Choose a tour and seats to calculate the required advance.';
        return;
    }

    const baseFare = Number(selectedTour.dataset.base || 0);
    const total = selected.reduce((sum, option) => sum + baseFare + Number(option.dataset.price || 0), 0);
    const percentage = Number(selectedTour.dataset.deposit);
    const advance = Math.round(total * percentage) / 100;
    advancePreview.textContent = `Collect ${percentage}% advance now: INR ${advance.toFixed(2)}. Remaining INR ${Math.max(0, total - advance).toFixed(2)} is due by boarding.`;
}

tourSelect.addEventListener('change', () => {
    seatSelect.replaceChildren();
    (tourSelect.selectedOptions[0].dataset.seats || '').split(',').filter(Boolean).forEach(item => {
        const [id, name, price] = item.split('|');
        const option = new Option(name, id);
        option.dataset.price = price;
        seatSelect.add(option);
    });
    updateAdvancePreview();
});

seatSelect.addEventListener('change', () => {
    passengerFields.innerHTML = [...seatSelect.selectedOptions].map((option, index) => `<fieldset><legend>Seat ${option.text}</legend><input type="hidden" name="seat_ids[]" value="${option.value}"><label>Passenger name<input required name="passenger_names[${index}]"></label><label>Age<input type="number" min="1" max="120" required name="ages[${index}]"></label></fieldset>`).join('');
    updateAdvancePreview();
});
</script>
@endsection
