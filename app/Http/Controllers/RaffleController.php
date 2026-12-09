<?php

namespace App\Http\Controllers;

use App\Enums\RaffleStatus;
use App\Http\Requests\StoreRaffleRequest;
use App\Http\Requests\UpdateRaffleRequest;
use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        $raffle = $request->user()->raffles()->create($request->validated());

        return to_route('raffles.show', $raffle)->with('success', 'Raffle created.');
    }

    public function show(Raffle $raffle): Response
    {
        Gate::authorize('view', $raffle);

        $raffle->loadCount(['prizes', 'entries']);

        return Inertia::render('Raffles/Show', [
            'raffle' => $raffle,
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
        $raffle->update($request->validated());

        return to_route('raffles.show', $raffle)->with('success', 'Raffle updated.');
    }

    public function destroy(Raffle $raffle): RedirectResponse
    {
        Gate::authorize('delete', $raffle);

        $raffle->delete();

        return to_route('raffles.index')->with('success', 'Raffle deleted.');
    }
}
