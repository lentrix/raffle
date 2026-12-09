<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every draw of the raffle, including disqualified ones, newest first.
 * Access to the raffle is checked by the route group.
 */
class DrawHistoryController extends Controller
{
    public function index(Raffle $raffle): Response
    {
        return Inertia::render('Winners/History', [
            'raffle' => $raffle,
            'draws' => $raffle->draws()
                ->with(['entry:id,name,reference', 'prize:id,name'])
                ->latest('drawn_at')
                ->latest('id')
                ->paginate(50),
        ]);
    }
}
