<?php

namespace App\Http\Controllers;

use App\Enums\DrawStatus;
use App\Enums\RaffleStatus;
use App\Http\Requests\StoreRaffleRequest;
use App\Http\Requests\UpdateRaffleRequest;
use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RaffleController extends Controller
{
    /**
     * List the user's own raffles.
     */
    public function index(Request $request): Response
    {
        $raffles = $request->user()->raffles()
            ->withCount(['prizes', 'entries'])
            ->latest('date')
            ->latest('id')
            ->paginate(15);

        return Inertia::render('Raffles/Index', [
            'raffles' => $raffles,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Raffles/Create');
    }

    public function store(StoreRaffleRequest $request): RedirectResponse
    {
        $raffle = $request->user()->raffles()->create([
            ...$request->safe()->except('logo'),
            'logo_path' => $request->file('logo')?->store('logos', 'public'),
        ]);

        return to_route('raffles.show', $raffle)->with('success', 'Raffle created.');
    }

    /**
     * The raffle's dashboard.
     */
    public function show(Raffle $raffle): Response
    {
        Gate::authorize('view', $raffle);

        $raffle->loadCount([
            'entries',
            'entries as non_winning_count' => fn ($query) => $query->nonWinning(),
            'draws as winners_count' => fn ($query) => $query->where('status', DrawStatus::Won),
            'draws as claimed_count' => fn ($query) => $query->where('status', DrawStatus::Won)->whereNotNull('claimed_at'),
            'draws as disqualified_count' => fn ($query) => $query->where('status', DrawStatus::Disqualified),
        ]);

        $prizes = $raffle->prizes()
            ->withCount('wonDraws')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'raffle_id', 'name', 'quantity', 'photo_path']);

        return Inertia::render('Raffles/Show', [
            'raffle' => $raffle,
            'prizes' => $prizes,
            'stats' => [
                'entries' => $raffle->entries_count,
                'nonWinning' => $raffle->non_winning_count,
                'prizes' => $prizes->count(),
                'prizesToDraw' => $prizes->filter(fn ($prize) => $prize->remainingSlots() > 0)->count(),
                'winnerSlots' => $prizes->sum('quantity'),
                'winners' => $raffle->winners_count,
                'claimed' => $raffle->claimed_count,
                'disqualified' => $raffle->disqualified_count,
            ],
        ]);
    }

    public function edit(Raffle $raffle): Response
    {
        Gate::authorize('update', $raffle);

        return Inertia::render('Raffles/Edit', [
            'raffle' => $raffle,
            'statuses' => RaffleStatus::options(),
        ]);
    }

    public function update(UpdateRaffleRequest $request, Raffle $raffle): RedirectResponse
    {
        $attributes = $request->safe()->except(['logo', 'remove_logo']);
        $oldLogo = $raffle->logo_path;

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $request->file('logo')->store('logos', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $attributes['logo_path'] = null;
        }

        $raffle->update($attributes);

        if ($oldLogo && $oldLogo !== $raffle->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }

        return to_route('raffles.show', $raffle)->with('success', 'Raffle updated.');
    }

    public function destroy(Raffle $raffle): RedirectResponse
    {
        Gate::authorize('delete', $raffle);

        $files = $raffle->prizes()->whereNotNull('photo_path')->pluck('photo_path')
            ->push($raffle->logo_path)
            ->filter()
            ->all();

        $raffle->delete();

        Storage::disk('public')->delete($files);

        return to_route('raffles.index')->with('success', 'Raffle deleted.');
    }
}
