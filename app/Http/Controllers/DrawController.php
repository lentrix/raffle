<?php

namespace App\Http\Controllers;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Prize;
use App\Models\Raffle;
use App\Services\CannotDrawException;
use App\Services\RaffleDrawer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The draw page, and drawing a winner. Access to the raffle is checked by
 * the route group.
 */
class DrawController extends Controller
{
    /**
     * How many names the page gets for the name-flashing animation.
     */
    private const NAME_POOL_SIZE = 300;

    public function __construct(private RaffleDrawer $drawer) {}

    public function index(Raffle $raffle): Response
    {
        return Inertia::render('Draw/Index', [
            'raffle' => $raffle,
            'prizes' => fn () => $raffle->prizes()
                ->withCount('wonDraws')
                ->with(['wonDraws' => fn ($query) => $query->with('entry:id,name,reference')->orderBy('drawn_at')])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
            'recentWinners' => fn () => $raffle->draws()
                ->where('status', DrawStatus::Won)
                ->with(['entry:id,name', 'prize:id,name'])
                ->latest('drawn_at')
                ->latest('id')
                ->limit(8)
                ->get(),
            'counts' => fn () => [
                'all' => $raffle->entries()->count(),
                'nonWinning' => $raffle->entries()->nonWinning()->count(),
            ],
            'namePools' => fn () => [
                'all' => $raffle->entries()->inRandomOrder()->limit(self::NAME_POOL_SIZE)->pluck('name'),
                'nonWinning' => $raffle->entries()->nonWinning()->inRandomOrder()->limit(self::NAME_POOL_SIZE)->pluck('name'),
            ],
        ]);
    }

    /**
     * Draw one winner for a prize. Returns JSON, so the page can play the
     * animation and reveal the winner before showing it in its lists.
     */
    public function store(Request $request, Raffle $raffle): JsonResponse
    {
        $validated = $request->validate([
            'prize_id' => ['required', 'integer', Rule::exists(Prize::class, 'id')->where('raffle_id', $raffle->id)],
            'pool' => ['required', Rule::in(['non-winning', 'all'])],
        ]);

        $prize = $raffle->prizes()->findOrFail($validated['prize_id']);

        try {
            $draw = $this->drawer->draw($raffle, $prize, $validated['pool'] === 'all');
        } catch (CannotDrawException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'draw' => $this->present($draw),
        ], 201);
    }

    /**
     * Cancel a draw while its animation is still running. The draw is
     * deleted, so the prize slot stays open and nobody is shown as winner.
     */
    public function destroy(Raffle $raffle, Draw $draw): JsonResponse
    {
        try {
            $this->drawer->cancel($draw);
        } catch (CannotDrawException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Draw $draw): array
    {
        return [
            'id' => $draw->id,
            'prize_id' => $draw->prize_id,
            'entry' => $draw->entry->only(['id', 'name', 'reference', 'description']),
        ];
    }
}
