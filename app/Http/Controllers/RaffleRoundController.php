<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use App\Services\CannotDrawException;
use App\Services\RaffleDrawer;
use Illuminate\Http\RedirectResponse;

/**
 * Starting a new round of a raffle, so earlier winners can be drawn again.
 * Access to the raffle is checked by the route group.
 */
class RaffleRoundController extends Controller
{
    public function store(Raffle $raffle, RaffleDrawer $drawer): RedirectResponse
    {
        try {
            $round = $drawer->startNewRound($raffle);
        } catch (CannotDrawException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Round {$round} has started. Earlier winners can be drawn again.");
    }
}
