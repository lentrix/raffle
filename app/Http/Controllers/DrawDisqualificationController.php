<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Models\Raffle;
use App\Services\CannotDrawException;
use App\Services\RaffleDrawer;
use Illuminate\Http\RedirectResponse;

/**
 * Disqualifying a drawn winner, e.g. when they're not present. Access to the
 * raffle is checked by the route group.
 */
class DrawDisqualificationController extends Controller
{
    public function store(Raffle $raffle, Draw $draw, RaffleDrawer $drawer): RedirectResponse
    {
        try {
            $drawer->disqualify($draw);
        } catch (CannotDrawException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "{$draw->entry->name} was disqualified. The prize can be drawn again.");
    }
}
