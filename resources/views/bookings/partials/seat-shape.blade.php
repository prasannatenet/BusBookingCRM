@php
    $isSleeper = $type === 'sleeper_berth';
    $isSeat = in_array($type, ['regular_seat', 'semi_sleeper', 'ladies_seat', 'blocked_seat'], true);
    $priceText = fmod((float) $price, 1.0) === 0.0 ? (string) (int) $price : number_format((float) $price, 2, '.', '');
@endphp
@if ($isSleeper)
    @php($berthClass = 'bus-berth-shape'.(in_array($rotation, [90, 270], true) ? ' is-horizontal' : '').($rotation === 180 ? ' pillow-top' : '').($rotation === 90 ? ' pillow-right' : '').($rotation === 270 ? ' pillow-left' : ''))
    <span class="{{ $berthClass }}">
        @if ($blocked)<span class="bus-berth-code">{{ $seatNumber }}</span><svg viewBox="0 0 20 20" class="bus-blocked-svg" aria-hidden="true"><circle cx="10" cy="6.2" r="2.2" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M6.2 14.2a3.8 3.8 0 0 1 7.6 0M5 5l10 10M15 5L5 15" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>@else<span class="bus-berth-code">{{ $seatNumber }}</span><span class="bus-berth-pillow"></span>@endif
    </span>
    <span class="bus-tile-caption">{{ $blocked ? 'Unavailable' : '₹'.$priceText }}</span>
@elseif ($isSeat)
    <span class="bus-seat-shape"><span class="bus-seat-svg-wrap" style="transform:rotate({{ $rotation }}deg)">
        @if ($blocked)<svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><rect x="4.5" y="2.5" width="23" height="19.5" rx="4" class="seat-cushion-blocked"/><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame-blocked"/><circle cx="16" cy="9.5" r="2.1" class="seat-blocked-mark"/><path d="M12.2 16.5a3.8 3.8 0 0 1 7.6 0M11 7l10 10M21 7L11 17" class="seat-blocked-cross"/></svg>@else<svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame"/><rect x="5.5" y="2.2" width="21" height="19.2" rx="3.5" class="seat-cushion"/><rect x="7" y="22.2" width="18" height="3.8" rx="1.8" class="seat-backrest"/></svg>@endif
    </span><span class="bus-seat-code">{{ $seatNumber }}</span></span><span class="bus-tile-caption">{{ $blocked ? 'Unavailable' : '₹'.$priceText }}</span>
@elseif (! in_array($type, ['aisle', 'space'], true))
    @php($icon = match ($type) {'conductor' => 'bi-person-badge', 'stair' => 'bi-bar-chart-steps', 'toilet' => 'bi-badge-wc', 'pantry' => 'bi-cup-hot', default => 'bi-grid-3x3'})
    <span class="bus-facility-badge" style="transform:rotate({{ $rotation }}deg)"><i class="bi {{ $icon }}" aria-hidden="true"></i><span>{{ $item['label'] ?? ucfirst(str_replace('_', ' ', $type)) }}</span></span>
@endif
