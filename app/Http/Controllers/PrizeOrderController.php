<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The drawing order of a raffle's prizes.
 */
class PrizeOrderController extends Controller
{
    public function update(Request $request, Raffle $raffle): RedirectResponse
    {
        $validated = $request->validate([
            'prizes' => ['required', 'array'],
            'prizes.*' => ['integer', 'distinct'],
        ]);

        $prizeIds = $raffle->prizes()->pluck('id');
        $newOrder = collect($validated['prizes'])->map(fn ($id) => (int) $id);

        // The new order must list exactly this raffle's prizes.
        if ($newOrder->sort()->values()->all() !== $prizeIds->sort()->values()->all()) {
            throw ValidationException::withMessages([
                'prizes' => 'The prize list has changed. Reload the page and try again.',
            ]);
        }

        DB::transaction(function () use ($raffle, $newOrder) {
            foreach ($newOrder as $position => $prizeId) {
                $raffle->prizes()->whereKey($prizeId)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }
}
