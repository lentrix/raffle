<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Raffle;
use App\Services\CannotDrawException;
use App\Services\RaffleDrawer;
use Illuminate\Http\RedirectResponse;

/**
 * Reinstating a disqualified entry, so it can be drawn again. Access to the
 * raffle is checked by the route group.
 */
class EntryReinstatementController extends Controller
{
    public function store(Raffle $raffle, Entry $entry, RaffleDrawer $drawer): RedirectResponse
    {
        try {
            $drawer->reinstate($entry);
        } catch (CannotDrawException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "{$entry->name} was reinstated and can be drawn again.");
    }
}
