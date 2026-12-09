<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The raffle's prizes with their winners. Access to the raffle is checked
 * by the route group.
 */
class WinnerController extends Controller
{
    public function index(Raffle $raffle): Response
    {
        return Inertia::render('Winners/Index', [
            'raffle' => $raffle,
            'prizes' => $raffle->prizesWithWinners(),
        ]);
    }
}
