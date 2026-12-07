<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveSeatLayoutRequest;
use App\Models\Bus;
use App\Models\SeatLayout;
use App\Models\SeatLayoutTemplate;
use App\Services\Admin\BusSeatLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SeatLayoutController extends Controller
{
    public function index(): View
    {
        return view('admin.seat-layouts.index', [
            'buses' => Bus::query()
                ->withCount('seatLayouts')
                ->orderBy('bus_name')
                ->paginate(15),
        ]);
    }

    public function edit(Bus $bus): View
    {
        $bus->load('seatLayouts');

        return view('admin.seat-layouts.builder', [
            'bus' => $bus,
            'layouts' => $bus->seatLayouts,
            'layoutStates' => $bus->seatLayouts->map(static fn (SeatLayout $layout): array => [
                'deck_number' => $layout->deck_number,
                'layout_name' => $layout->layout_name,
                'mode' => $layout->layout_data['mode'],
                'rows' => $layout->layout_data['rows'],
                'columns' => $layout->layout_data['columns'],
                'items' => $layout->items(),
            ])->values(),
            'templates' => SeatLayoutTemplate::query()->orderBy('name')->get(),
            'seatTypes' => config('buses.seat_types'),
        ]);
    }

    public function update(
        SaveSeatLayoutRequest $request,
        Bus $bus,
        BusSeatLayoutService $layoutService,
    ): RedirectResponse {
        $validated = $request->validated();
        $layoutService->save($bus, $validated['layouts'], $validated['template_name'] ?? null);

        return redirect()->route('admin.buses.seat-layouts.edit', $bus)
            ->with('success', isset($validated['template_name'])
                ? 'Seat layouts saved and template created.'
                : 'Seat layouts saved.');
    }

    public function applyTemplate(
        Bus $bus,
        SeatLayoutTemplate $template,
        BusSeatLayoutService $layoutService,
    ): RedirectResponse {
        if (($template->layout_data['total_decks'] ?? null) !== $bus->total_decks) {
            return back()->withErrors([
                'template' => 'This template has a different number of decks than the selected bus.',
            ]);
        }

        $layoutService->applyTemplate($bus, $template);

        return back()->with('success', 'Seat layout template applied.');
    }

    public function duplicateDeck(Request $request, Bus $bus, SeatLayout $seatLayout, BusSeatLayoutService $layoutService): RedirectResponse
    {
        $validated = $request->validate([
            'target_deck' => ['required', 'integer', Rule::in(range(1, $bus->total_decks))],
        ]);

        if ((int) $validated['target_deck'] === $seatLayout->deck_number) {
            return back()->withErrors(['target_deck' => 'Choose a different deck to duplicate to.']);
        }

        $layoutService->duplicateDeck($bus, $seatLayout, (int) $validated['target_deck']);

        return back()->with('success', 'Deck layout duplicated. Review the copied seat numbers before saving any changes.');
    }

    public function destroyTemplate(SeatLayoutTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Seat layout template deleted.');
    }
}
