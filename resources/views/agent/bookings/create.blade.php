@extends('agent.layouts.app')
@section('title', 'Create Booking')
@section('content')
<h1 class="h3 mb-3">Create Offline Booking</h1>
<form method="POST" action="{{ route('agent.bookings.store') }}" class="card agent-card"><div class="card-body p-4">@csrf
<h2 class="h5">Trip and Seats</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Booking City</label><select class="form-select" name="booking_city_id" required><option value="">Choose assigned city</option>@foreach($agent->cities as $city)<option value="{{ $city->id }}">{{ $city->name }}{{ $city->state ? ', '.$city->state : '' }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Tour</label><select class="form-select" name="tour_id" id="tourChoice" required><option value="">Choose a tour</option>@foreach($tours as $tour)<option value="{{ $tour->id }}">{{ $tour->tour_name }} · {{ $tour->source }} to {{ $tour->destination }} · {{ $tour->journey_date?->format('d M Y') }}</option>@endforeach</select></div><div class="col-12"><label class="form-label">Available seats</label><div class="row g-2" id="seatChoices"><p class="text-muted">Choose a tour to load its available seats.</p></div></div><div class="col-md-6"><label class="form-label">Boarding Point</label><select class="form-select" name="boarding_point_id" id="boardingChoice"><option value="">Tour origin</option></select></div><div class="col-md-6"><label class="form-label">Dropping Point</label><select class="form-select" name="dropping_point_id" id="droppingChoice"><option value="">Tour destination</option></select></div></div>
<h2 class="h5">Customer Details</h2><div class="row g-3 mb-4"><div class="col-md-4"><label class="form-label">Customer Name</label><input class="form-control" name="customer_name" required maxlength="120"></div><div class="col-md-4"><label class="form-label">Mobile Number</label><input class="form-control" name="customer_phone" required maxlength="30"></div><div class="col-md-4"><label class="form-label">Email Address</label><input class="form-control" type="email" name="customer_email" required maxlength="190"></div><div class="col-md-4"><label class="form-label">Alternate Mobile</label><input class="form-control" name="alternate_phone" maxlength="30"></div></div>
<h2 class="h5">Passenger Details</h2><div id="passengerFields" class="row g-3 mb-4"><p class="text-muted">Select seats to enter passenger information.</p></div><h2 class="h5">Payment Collection</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Payment Method</label><select class="form-select" name="payment_method" required><option value="cash">Cash</option><option value="upi">UPI</option><option value="bank_transfer">Bank Transfer</option><option value="card">Card</option><option value="pay_at_counter">Pay at Counter</option><option value="pending">Payment Pending</option></select></div><div class="col-md-6"><p class="form-text mt-4">Payment is recorded as pending and requires authorized confirmation.</p></div></div><button class="btn btn-primary btn-lg">Create Booking</button></div></form>
<script>
const tourData = @json($tours->map(fn ($tour) => ['id' => $tour->id, 'seats' => $tour->seatInventories->where('availability_status', 'available')->map(fn ($seat) => ['id' => $seat->id, 'number' => $seat->seat_number, 'type' => $seat->seat_type, 'price' => $seat->price ?? $tour->base_price])->values(), 'stops' => $tour->stops->map(fn ($stop) => ['id' => $stop->id, 'name' => $stop->stop_name, 'pickup' => $stop->pickup_enabled, 'drop' => $stop->drop_enabled])->values()])->values());
const tourChoice = document.getElementById('tourChoice');
const seatChoices = document.getElementById('seatChoices');
const passengerFields = document.getElementById('passengerFields');
const boardingChoice = document.getElementById('boardingChoice');
const droppingChoice = document.getElementById('droppingChoice');
function fillStops(select, stops, key) {
    select.innerHTML = '<option value="">Use tour '+(key === 'pickup' ? 'origin' : 'destination')+'</option>';
    stops.filter(stop => stop[key]).forEach(stop => select.add(new Option(stop.name, stop.id)));
}
function fillPassengers() {
    const selected = [...seatChoices.querySelectorAll('input[type=checkbox]:checked')];
    passengerFields.replaceChildren();
    selected.forEach((checkbox, index) => {
        const seat = JSON.parse(checkbox.dataset.seat);
        const col = document.createElement('div');
        col.className = 'col-md-6';
        const fieldset = document.createElement('fieldset');
        fieldset.className = 'border rounded p-3';
        const legend = document.createElement('legend');
        legend.className = 'float-none w-auto fs-6';
        legend.textContent = `Seat ${seat.number} · ${seat.type} · ₹${Number(seat.price).toFixed(2)}`;
        fieldset.append(legend);
        const seatId = document.createElement('input');
        seatId.type = 'hidden'; seatId.name = 'seat_ids[]'; seatId.value = seat.id;
        fieldset.append(seatId);
        [['Passenger Name', 'text', `passenger_names[${index}]`], ['Age', 'number', `ages[${index}]`]].forEach(([labelText, type, name]) => {
            const label = document.createElement('label'); label.className = 'form-label'; label.textContent = labelText;
            const input = document.createElement('input'); input.className = 'form-control mb-2'; input.name = name; input.type = type; input.required = true;
            if (type === 'number') { input.min = '1'; input.max = '120'; }
            if (type === 'text') input.maxLength = 120;
            fieldset.append(label, input);
        });
        const genderLabel = document.createElement('label'); genderLabel.className = 'form-label'; genderLabel.textContent = 'Gender';
        const gender = document.createElement('select'); gender.className = 'form-select'; gender.name = `genders[${index}]`; gender.required = true;
        [['other', 'Other'], ['male', 'Male'], ['female', 'Female']].forEach(([value, text]) => gender.add(new Option(text, value)));
        fieldset.append(genderLabel, gender);
        col.append(fieldset);
        passengerFields.append(col);
    });
    if (selected.length === 0) passengerFields.innerHTML = '<p class="text-muted">Select seats to enter passenger information.</p>';
}
tourChoice.addEventListener('change', () => {
    const tour = tourData.find(item => String(item.id) === tourChoice.value);
    seatChoices.replaceChildren();
    if (!tour) return;
    tour.seats.forEach(seat => {
        const col = document.createElement('div');
        col.className = 'col-6 col-md-3';
        const label = document.createElement('label');
        label.className = 'border rounded p-2 d-block';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox'; checkbox.className = 'form-check-input me-2'; checkbox.dataset.seat = JSON.stringify(seat);
        checkbox.addEventListener('change', fillPassengers);
        label.append(checkbox, document.createTextNode(`${seat.number} · ₹${Number(seat.price).toFixed(2)}`));
        col.append(label); seatChoices.append(col);
    });
    if (tour.seats.length === 0) seatChoices.innerHTML = '<p class="text-muted">No available seats for this tour.</p>';
    fillStops(boardingChoice, tour.stops, 'pickup'); fillStops(droppingChoice, tour.stops, 'drop'); fillPassengers();
});
</script>
@endsection
