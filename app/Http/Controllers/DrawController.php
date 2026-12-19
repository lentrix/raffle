<?php

namespace App\Http\Controllers;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Services\CannotDrawException;
use App\Services\RaffleDrawer;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            'counts' => fn () => array_map(
                fn (HasMany $entries) => $entries->count(),
                $this->entryPools($raffle),
            ),
            'namePools' => fn () => array_map(
                fn (HasMany $entries) => $entries->inRandomOrder()->limit(self::NAME_POOL_SIZE)->pluck('name'),
                $this->entryPools($raffle),
            ),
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
            'include_disqualified' => ['sometimes', 'boolean'],
        ]);

        $prize = $raffle->prizes()->findOrFail($validated['prize_id']);

        try {
            $draw = $this->drawer->draw(
                $raffle,
                $prize,
                fromAllEntries: $validated['pool'] === 'all',
                includeDisqualified: $request->boolean('include_disqualified'),
            );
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
     * The sets of entries the draw page can draw from. Non-winning means
     * without a win in the current round.
     *
     * @return array{
     *     all: HasMany<Entry, Raffle>,
     *     nonWinning: HasMany<Entry, Raffle>,
     *     allWithDisqualified: HasMany<Entry, Raffle>,
     *     nonWinningWithDisqualified: HasMany<Entry, Raffle>,
     * }
     */
    private function entryPools(Raffle $raffle): array
    {
        return [
            'all' => $raffle->entries()->notDisqualified(),
            'nonWinning' => $raffle->entries()->nonWinningInRound($raffle->current_round)->notDisqualified(),
            'allWithDisqualified' => $raffle->entries(),
            'nonWinningWithDisqualified' => $raffle->entries()->nonWinningInRound($raffle->current_round),
        ];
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
