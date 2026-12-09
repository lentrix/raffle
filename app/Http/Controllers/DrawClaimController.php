<?php

namespace App\Http\Controllers;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;

/**
 * Marking whether a winner has collected their prize. Access to the raffle
 * is checked by the route group.
 */
class DrawClaimController extends Controller
{
    public function store(Raffle $raffle, Draw $draw): RedirectResponse
    {
        if ($draw->status !== DrawStatus::Won) {
            return back()->with('error', 'Only winners can claim a prize.');
        }

        $draw->update(['claimed_at' => $draw->claimed_at ?? now()]);

        return back()->with('success', "{$draw->entry->name} has claimed the prize.");
    }

    public function destroy(Raffle $raffle, Draw $draw): RedirectResponse
    {
        $draw->update(['claimed_at' => null]);

        return back()->with('success', "{$draw->entry->name} is marked as not claimed.");
    }
}
