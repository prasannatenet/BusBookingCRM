<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTourController extends Controller
{
    public function index(Request $request): View
    {
        $tours = Tour::query()
            ->where('status', 'published')
            ->whereDate('departure_date', '>=', today())
            ->when($request->filled('from'), fn (Builder $query) => $query->where('source', 'like', '%'.$request->input('from').'%'))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('destination', 'like', '%'.$request->input('to').'%'))
            ->when($request->filled('date'), fn (Builder $query) => $query->whereDate('departure_date', $request->input('date')))
            ->when($request->filled('bus_type'), fn (Builder $query) => $query->whereHas('bus', fn (Builder $bus) => $bus->where('bus_type', $request->input('bus_type'))))
            ->when($request->filled('max_price'), fn (Builder $query) => $query->where('base_price', '<=', $request->input('max_price')))
            ->when($request->boolean('available'), fn (Builder $query) => $query->whereHas('seatInventories', fn (Builder $seats) => $seats->where('availability_status', 'available')))
            ->with('amenities')
            ->withCount([
                'seatInventories as available_seats_count' => fn (Builder $query) => $query->where('availability_status', 'available'),
            ])
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->paginate(9);

        return view('tours.index', ['tours' => $tours, 'busTypes' => Bus::query()->distinct()->orderBy('bus_type')->pluck('bus_type')]);
    }

    public function show(Tour $tour): View
    {
        if ($tour->status !== 'published' || $tour->departure_date->lt(today())) {
            abort(404);
        }

        $tour->load(['images', 'amenities', 'bus.amenities', 'stops', 'seatInventories']);
        $tour->loadCount([
            'seatInventories as available_seats_count' => fn (Builder $query) => $query->where('availability_status', 'available'),
        ]);

        return view('tours.show', ['tour' => $tour]);
    }
}
