@extends('agent.layouts.app')
@section('title', 'Create Booking')
@push('styles')
<style>
.agent-seat-layout{display:grid;gap:1rem}.agent-bus-deck{max-width:780px;padding:1rem;border:1px solid var(--line);border-radius:16px;background:#f8fafc}.agent-bus-deck h3{margin:0 0 .85rem;font-size:.95rem;font-weight:700}.agent-bus-front{display:flex;align-items:center;justify-content:space-between;margin:0 auto .7rem;padding:.55rem .8rem;max-width:520px;border:1px solid #dce4ed;border-radius:28px 28px 10px 10px;background:#fff;color:#718096;font-size:.7rem;font-weight:800}.agent-bus-front i{font-size:1.1rem}.agent-bus-floor{display:grid;grid-template-columns:repeat(var(--seat-columns),minmax(48px,1fr));gap:.6rem;max-width:520px;margin:auto;padding:.65rem;border:1px solid #dce4ed;border-top:0;border-radius:0 0 18px 18px;background:#fff}.agent-bus-cell{display:grid;min-width:0;min-height:64px;place-items:center}.agent-layout-seat{position:relative;display:flex;width:100%;min-height:58px;flex-direction:column;align-items:center;justify-content:center;gap:.1rem;border:1px solid;border-radius:10px;background:#fff;font-size:.78rem;cursor:pointer}.agent-layout-seat strong{font-size:.8rem}.agent-layout-seat small{font-size:.65rem}.agent-layout-seat.is-available{border-color:#a9d4bd;color:#286b4a;background:#f0faf4}.agent-layout-seat.is-available:hover{border-color:#3b9a69;box-shadow:0 0 0 3px rgb(59 154 105 / 12%)}.agent-layout-seat.is-unavailable{border-color:#e5c1c1;color:#8d4b4b;background:#faeeee;cursor:not-allowed}.agent-layout-seat.is-berth{min-height:100px}.agent-seat-checkbox{position:absolute;top:4px;left:4px;width:14px;height:14px;margin:0;accent-color:#258452}.agent-layout-seat:has(.agent-seat-checkbox:checked){border-color:#245eb7;color:#194987;background:#eaf2ff;box-shadow:0 0 0 2px rgb(36 94 183 / 15%)}.agent-seat-legend{display:flex;flex-wrap:wrap;gap:.7rem 1.2rem;margin-top:.75rem;color:#586579;font-size:.8rem}.agent-seat-legend span{display:inline-flex;align-items:center;gap:.4rem}.agent-seat-legend i{width:12px;height:12px;border:1px solid;border-radius:3px}.seat-legend-available{border-color:#a9d4bd;background:#f0faf4}.seat-legend-selected{border-color:#245eb7;background:#eaf2ff}.seat-legend-booked{border-color:#e5c1c1;background:#faeeee}@media(max-width:520px){.agent-bus-deck{padding:.65rem}.agent-bus-floor{gap:.35rem;padding:.4rem}.agent-bus-cell{min-height:54px}.agent-layout-seat{min-height:50px;font-size:.68rem}.agent-layout-seat.is-berth{min-height:78px}}
.agent-bus-deck{max-width:900px;margin:0 auto;padding:1rem 1.35rem;border-radius:22px;background:#f4f7fa}.agent-bus-front,.agent-bus-rear{max-width:680px;margin-inline:auto;border:1px solid #d7e0e8;background:#fff;color:#64748b}.agent-bus-front{margin-bottom:0;border-radius:32px 32px 4px 4px}.agent-bus-rear{padding:.45rem;text-align:center;border-top:0;border-radius:0 0 14px 14px;font-size:.65rem;font-weight:800;letter-spacing:.12em}.agent-bus-body{display:grid;grid-template-columns:38px minmax(0,1fr) 38px;gap:.45rem;max-width:680px;margin:auto;padding:0 .55rem;border-inline:1px solid #d7e0e8;background:#fff}.agent-bus-side-rail{display:flex;min-height:100%;align-items:center;justify-content:center;writing-mode:vertical-rl;color:#8793a0;font-size:.58rem;font-weight:800;letter-spacing:.12em}.agent-bus-side-rail:last-child{transform:rotate(180deg)}.agent-bus-floor{width:100%;max-width:none;margin:0;padding:.7rem .5rem;border:0;border-inline:1px dashed #d9e1e8;border-radius:0;background:linear-gradient(90deg,#fff 0%,#f9fbfd 48%,#fff 100%)}.agent-bus-cell{position:relative}.agent-deck-tabs{display:flex;justify-content:center;gap:.6rem;margin:0 auto 1rem}.agent-deck-tab{border:1px solid #d6e0e8;border-radius:999px;padding:.55rem 1.1rem;color:#536477;background:#fff;font-weight:700}.agent-deck-tab.is-active{border-color:#245eb7;color:#fff;background:#245eb7}.agent-deck-tab:focus-visible{outline:3px solid rgb(36 94 183 / 25%);outline-offset:2px}@media(max-width:520px){.agent-bus-deck{padding:.65rem .4rem}.agent-bus-body{grid-template-columns:22px minmax(0,1fr) 22px;gap:.2rem;padding:0 .25rem}.agent-bus-side-rail{font-size:.47rem}.agent-bus-floor{gap:.25rem;padding:.4rem .25rem}.agent-bus-cell{min-height:48px}.agent-layout-seat{min-height:44px;padding-top:7px}.agent-seat-checkbox{width:12px;height:12px}}.agent-advance-summary{display:grid;gap:.2rem;margin:.8rem 0;padding:1rem;border:1px solid #cbdcf4;border-radius:12px;background:#f1f6ff;color:#345477}.agent-advance-summary>strong{font-size:1.45rem;color:#245eb7}.agent-advance-summary small{color:#65748a}.agent-advance-ack{display:flex;align-items:flex-start;gap:.65rem;color:#435366;font-size:.85rem;line-height:1.5}.agent-advance-ack input{width:18px;height:18px;flex:0 0 auto;margin-top:.1rem;accent-color:#245eb7}</style>
@endpush
@section('content')
<h1 class="h3 mb-3">Create Offline Booking</h1>
<form method="POST" action="{{ route('agent.bookings.store') }}" class="card agent-card"><div class="card-body p-4">@csrf
<h2 class="h5">Trip and Seats</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Booking City</label><select class="form-select" name="booking_city_id" required><option value="">Choose assigned city</option>@foreach($agent->cities as $city)<option value="{{ $city->id }}">{{ $city->name }}{{ $city->state ? ', '.$city->state : '' }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Tour</label><select class="form-select" name="tour_id" id="tourChoice" required><option value="">Choose a tour</option>@foreach($tours as $tour)<option value="{{ $tour->id }}">{{ $tour->tour_name }} · {{ $tour->source }} to {{ $tour->destination }} · {{ $tour->journey_date?->format('d M Y') }}</option>@endforeach</select></div><div class="col-12"><label class="form-label">Choose seats</label><div id="seatChoices" class="agent-seat-layout"><p class="text-muted">Choose a tour to load its bus layout.</p></div><div class="agent-seat-legend"><span><i class="seat-legend-available"></i> Available</span><span><i class="seat-legend-selected"></i> Selected</span><span><i class="seat-legend-booked"></i> Booked / unavailable</span></div></div><div class="col-md-6"><label class="form-label">Boarding Point</label><select class="form-select" name="boarding_point_id" id="boardingChoice"><option value="">Tour origin</option></select></div><div class="col-md-6"><label class="form-label">Dropping Point</label><select class="form-select" name="dropping_point_id" id="droppingChoice"><option value="">Tour destination</option></select></div></div>
<h2 class="h5">Customer Details</h2><div class="row g-3 mb-4"><div class="col-md-4"><label class="form-label">Customer Name</label><input class="form-control" name="customer_name" required maxlength="120"></div><div class="col-md-4"><label class="form-label">Mobile Number</label><input class="form-control" name="customer_phone" required maxlength="30"></div><div class="col-md-4"><label class="form-label">Email Address</label><input class="form-control" type="email" name="customer_email" required maxlength="190"></div><div class="col-md-4"><label class="form-label">Alternate Mobile</label><input class="form-control" name="alternate_phone" maxlength="30"></div></div>
<h2 class="h5">Passenger Details</h2><div id="passengerFields" class="row g-3 mb-4"><p class="text-muted">Select seats to enter passenger information.</p></div><h2 class="h5">Payment Collection</h2><div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Payment Gateway</label><select class="form-select" name="payment_gateway_id" required><option value="">Choose an admin-configured gateway</option>@foreach($paymentGateways as $gateway)<option value="{{ $gateway->id }}">{{ $gateway->name }}{{ $gateway->is_default ? ' (Default)' : '' }}</option>@endforeach</select>@if($paymentGateways->isEmpty())<small class="text-danger">No active payment gateways are configured. Ask the admin to enable a provider before creating an agent booking.</small>@endif</div><div class="col-md-6"><div class="agent-advance-summary"><span>Advance due now (<strong id="advancePercentage">20</strong>%)</span><strong id="advanceAmount">INR 0.00</strong><small>Remaining balance: <b id="remainingAmount">INR 0.00</b></small></div><label class="agent-advance-ack"><input type="checkbox" name="advance_payment_confirmed" value="1" required><span>I am paying the displayed advance using the selected gateway now. The booking remains unconfirmed until the admin verifies the payment.</span></label></div></div><button class="btn btn-primary btn-lg">Create Booking</button></div></form>
<script>
const tourData = @json($tourData);
const tourChoice = document.getElementById('tourChoice');
const seatChoices = document.getElementById('seatChoices');
const passengerFields = document.getElementById('passengerFields');
const boardingChoice = document.getElementById('boardingChoice');
const droppingChoice = document.getElementById('droppingChoice');
function fillStops(select, stops, key) {
    select.innerHTML = '<option value="">Use tour '+(key === 'pickup' ? 'origin' : 'destination')+'</option>';
    stops.filter(stop => stop[key]).forEach(stop => select.add(new Option(stop.name, stop.id)));
}
function updateAdvanceSummary(tour) {
    const selectedSeats = [...seatChoices.querySelectorAll('input[type=checkbox]:checked')].map(input => JSON.parse(input.dataset.seat));
    const bookingTotal = selectedSeats.reduce((total, seat) => {
        const matchingRule = tour.pricingRules.filter(rule =>
            (!rule.boarding || String(rule.boarding) === boardingChoice.value)
            && (!rule.dropping || String(rule.dropping) === droppingChoice.value)
            && (!rule.seatType || rule.seatType === seat.type)
            && (!rule.seatNumber || rule.seatNumber.toLowerCase() === seat.number.toLowerCase())
            && (!rule.pricingCategory || rule.pricingCategory === seat.pricingCategory)
        ).sort((first, second) => {
            const score = rule => Number(Boolean(rule.boarding)) + Number(Boolean(rule.dropping)) + (Number(Boolean(rule.seatNumber)) * 2) + Number(Boolean(rule.seatType)) + Number(Boolean(rule.pricingCategory));
            return score(second) - score(first);
        })[0];
        return total + (matchingRule?.price ?? tour.basePrice) + Number(seat.price);
    }, 0);
    const advance = Math.round(bookingTotal * tour.depositPercentage) / 100;
    document.getElementById('advancePercentage').textContent = Number(tour.depositPercentage).toFixed(0);
    document.getElementById('advanceAmount').textContent = `${tour.currency} ${advance.toFixed(2)}`;
    document.getElementById('remainingAmount').textContent = `${tour.currency} ${Math.max(0, bookingTotal - advance).toFixed(2)}`;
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
    const tour = tourData.find(item => String(item.id) === tourChoice.value);
    if (tour) updateAdvanceSummary(tour);
}
tourChoice.addEventListener('change', () => {
    const tour = tourData.find(item => String(item.id) === tourChoice.value);
    seatChoices.replaceChildren();
    if (!tour) return;
    const decks = [...new Set(tour.seats.map(seat => seat.deck))].sort((a, b) => a - b);
    if (decks.length > 1) {
        const deckTabs = document.createElement('div');
        deckTabs.className = 'agent-deck-tabs';
        deckTabs.setAttribute('role', 'tablist');
        deckTabs.setAttribute('aria-label', 'Bus decks');
        decks.forEach((deck, index) => {
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.className = `agent-deck-tab ${index === 0 ? 'is-active' : ''}`;
            tab.textContent = deck === 1 ? 'Lower deck' : `Deck ${deck}`;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-selected', index === 0 ? 'true' : 'false');
            tab.addEventListener('click', () => {
                deckTabs.querySelectorAll('.agent-deck-tab').forEach(item => {
                    item.classList.toggle('is-active', item === tab);
                    item.setAttribute('aria-selected', item === tab ? 'true' : 'false');
                });
                seatChoices.querySelectorAll('.agent-bus-deck').forEach(panel => {
                    panel.hidden = panel.dataset.deck !== String(deck);
                });
            });
            deckTabs.append(tab);
        });
        seatChoices.append(deckTabs);
    }
    decks.forEach(deck => {
        const deckSeats = tour.seats.filter(seat => seat.deck === deck);
        const rows = Math.max(...deckSeats.map(seat => seat.row || 1));
        const columns = Math.max(...deckSeats.map(seat => seat.column || 1));
        const section = document.createElement('section');
        section.className = 'agent-bus-deck';
        section.dataset.deck = String(deck);
        section.hidden = decks.length > 1 && deck !== decks[0];
        const title = document.createElement('h3');
        title.textContent = decks.length > 1 ? `Deck ${deck}` : 'Bus layout';
        section.append(title);
        const front = document.createElement('div');
        front.className = 'agent-bus-front';
        front.innerHTML = '<span>FRONT</span><i class="bi bi-steering-wheel" aria-hidden="true"></i>';
        const body = document.createElement('div');
        body.className = 'agent-bus-body';
        const leftRail = document.createElement('div');
        leftRail.className = 'agent-bus-side-rail';
        leftRail.innerHTML = '<span>LEFT SIDE</span>';
        const floor = document.createElement('div');
        floor.className = 'agent-bus-floor';
        floor.style.setProperty('--seat-columns', columns);
        const rightRail = document.createElement('div');
        rightRail.className = 'agent-bus-side-rail';
        rightRail.innerHTML = '<span>RIGHT SIDE</span>';
        body.append(leftRail, floor, rightRail);
        const rear = document.createElement('div');
        rear.className = 'agent-bus-rear';
        rear.textContent = 'REAR';
        section.append(front, body, rear);
        for (let row = 1; row <= rows; row++) {
            for (let column = 1; column <= columns; column++) {
                const seat = deckSeats.find(item => (item.row || 1) === row && (item.column || 1) === column);
                const cell = document.createElement('div');
                cell.className = 'agent-bus-cell';
                if (!seat) {
                    cell.setAttribute('aria-hidden', 'true');
                    floor.append(cell);
                    continue;
                }
                const isAvailable = seat.availability === 'available';
                const label = document.createElement(isAvailable ? 'label' : 'div');
                label.className = `agent-layout-seat ${isAvailable ? 'is-available' : 'is-unavailable'} ${seat.type === 'sleeper_berth' ? 'is-berth' : ''}`;
                if (isAvailable) {
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.className = 'agent-seat-checkbox';
                    checkbox.dataset.seat = JSON.stringify(seat);
                    checkbox.addEventListener('change', fillPassengers);
                    label.append(checkbox);
                }
                const number = document.createElement('strong');
                number.textContent = seat.number;
                const detail = document.createElement('small');
                detail.textContent = isAvailable ? `₹${Number(seat.price).toFixed(0)}` : 'Booked';
                label.append(number, detail);
                if (!isAvailable) label.title = 'This seat is already booked or unavailable';
                cell.append(label);
                floor.append(cell);
            }
        }
        seatChoices.append(section);
    });
    if (tour.seats.length === 0) seatChoices.innerHTML = '<p class="text-muted">No available seats for this tour.</p>';
    fillStops(boardingChoice, tour.stops, 'pickup'); fillStops(droppingChoice, tour.stops, 'drop'); fillPassengers();
    updateAdvanceSummary(tour);
});
boardingChoice.addEventListener('change', () => { const tour = tourData.find(item => String(item.id) === tourChoice.value); if (tour) updateAdvanceSummary(tour); });
droppingChoice.addEventListener('change', () => { const tour = tourData.find(item => String(item.id) === tourChoice.value); if (tour) updateAdvanceSummary(tour); });
</script>
@endsection
