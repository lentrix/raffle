<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrizeRequest;
use App\Http\Requests\UpdatePrizeRequest;
use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Prizes of a raffle. Access to the raffle is checked by the route group.
 */
class PrizeController extends Controller
{
    public function index(Raffle $raffle): Response
    {
        return Inertia::render('Prizes/Index', [
            'raffle' => $raffle,
            'prizes' => $raffle->prizes()
                ->withCount('wonDraws')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function create(Raffle $raffle): Response
    {
        return Inertia::render('Prizes/Create', [
            'raffle' => $raffle,
        ]);
    }

    public function store(StorePrizeRequest $request, Raffle $raffle): RedirectResponse
    {
        $raffle->prizes()->create([
            ...$request->safe()->except('photo'),
            'photo_path' => $request->file('photo')?->store('prizes', 'public'),
            'sort_order' => (int) $raffle->prizes()->max('sort_order') + 1,
        ]);

        return to_route('raffles.prizes.index', $raffle)->with('success', 'Prize added.');
    }

    public function edit(Raffle $raffle, Prize $prize): Response
    {
        $prize->loadCount('wonDraws');

        return Inertia::render('Prizes/Edit', [
            'raffle' => $raffle,
            'prize' => $prize,
        ]);
    }

    public function update(UpdatePrizeRequest $request, Raffle $raffle, Prize $prize): RedirectResponse
    {
        $attributes = $request->safe()->except(['photo', 'remove_photo']);
        $oldPhoto = $prize->photo_path;

        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = $request->file('photo')->store('prizes', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $attributes['photo_path'] = null;
        }

        $prize->update($attributes);

        if ($oldPhoto && $oldPhoto !== $prize->photo_path) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return to_route('raffles.prizes.index', $raffle)->with('success', 'Prize updated.');
    }

    public function destroy(Raffle $raffle, Prize $prize): RedirectResponse
    {
        if ($prize->draws()->exists()) {
            return back()->with('error', 'This prize has already been drawn, so it can\'t be deleted.');
        }

        $prize->delete();

        if ($prize->photo_path) {
            Storage::disk('public')->delete($prize->photo_path);
        }

        return to_route('raffles.prizes.index', $raffle)->with('success', 'Prize deleted.');
    }
}
