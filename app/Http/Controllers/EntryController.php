<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntryRequest;
use App\Models\Entry;
use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Entries of a raffle. Access to the raffle is checked by the route group.
 */
class EntryController extends Controller
{
    public function index(Request $request, Raffle $raffle): Response
    {
        $search = trim((string) $request->query('search'));
        $status = in_array($request->query('status'), ['winners', 'non-winners'], true)
            ? $request->query('status')
            : 'all';

        $entries = $raffle->entries()
            ->with([
                'wonDraws' => fn ($query) => $query->with('prize:id,name')->orderBy('drawn_at'),
                'activeDisqualifications' => fn ($query) => $query->with('prize:id,name')->orderBy('drawn_at'),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn ($query) => $query
                    ->where('name', 'like', $pattern)
                    ->orWhere('reference', 'like', $pattern));
            })
            ->when($status === 'winners', fn ($query) => $query->winning())
            ->when($status === 'non-winners', fn ($query) => $query->nonWinning())
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Entries/Index', [
            'raffle' => $raffle,
            'entries' => $entries,
            'filters' => ['search' => $search, 'status' => $status],
            'counts' => [
                'all' => $raffle->entries()->count(),
                'winners' => $raffle->entries()->winning()->count(),
                'non-winners' => $raffle->entries()->nonWinning()->count(),
            ],
        ]);
    }

    public function store(EntryRequest $request, Raffle $raffle): RedirectResponse
    {
        $raffle->entries()->create($request->validated());

        return back()->with('success', 'Entry added.');
    }

    public function edit(Raffle $raffle, Entry $entry): Response
    {
        return Inertia::render('Entries/Edit', [
            'raffle' => $raffle,
            'entry' => $entry,
        ]);
    }

    public function update(EntryRequest $request, Raffle $raffle, Entry $entry): RedirectResponse
    {
        $entry->update($request->validated());

        return to_route('raffles.entries.index', $raffle)->with('success', 'Entry updated.');
    }

    public function destroy(Raffle $raffle, Entry $entry): RedirectResponse
    {
        if ($entry->draws()->exists()) {
            return back()->with('error', 'This entry has already been drawn, so it can\'t be deleted.');
        }

        $entry->delete();

        return back()->with('success', 'Entry deleted.');
    }
}
