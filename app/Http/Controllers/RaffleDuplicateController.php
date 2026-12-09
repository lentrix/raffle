<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use App\Services\RaffleDuplicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Making a copy of a raffle. Access to the raffle is checked by the route
 * group.
 */
class RaffleDuplicateController extends Controller
{
    public function store(Request $request, Raffle $raffle, RaffleDuplicator $duplicator): RedirectResponse
    {
        $validated = $request->validate([
            'include_entries' => ['boolean'],
        ]);

        $copy = $duplicator->duplicate($raffle, $validated['include_entries'] ?? false);

        return to_route('raffles.edit', $copy)->with('success', 'Raffle copied. Check its title and date.');
    }
}
