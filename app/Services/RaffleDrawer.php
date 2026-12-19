<?php

namespace App\Services;

use App\Enums\DrawStatus;
use App\Enums\RaffleStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Picks winners on the server, so the result can't be influenced from the
 * browser. The draw page's animation only reveals the saved result.
 *
 * Draw rules (see Project_Description.md):
 * - By default only non-winning entries can be drawn: entries without an
 *   active win in the raffle's current round.
 * - When nobody is left to draw, a new round can be started, so earlier
 *   winners can win once more. They keep the prizes they won.
 * - When drawing from all entries, an entry may win more than one prize
 *   in a round.
 * - An entry never wins the same prize twice, also not in a later round.
 * - Either way, entries that were disqualified for any prize of the raffle
 *   are left out, unless they were reinstated or disqualified entries are
 *   explicitly included.
 * - A prize can be drawn until it has as many active winners as its
 *   quantity. Disqualifying a winner frees that slot.
 * - A draw whose animation is cancelled is deleted without a record.
 */
class RaffleDrawer
{
    /**
     * How long after a draw it can still be cancelled. The draw animation
     * takes a few seconds; the rest is room for a slow connection.
     */
    public const CANCEL_WINDOW_SECONDS = 120;

    /**
     * Draw one winner for the prize.
     *
     * @throws CannotDrawException
     */
    public function draw(Raffle $raffle, Prize $prize, bool $fromAllEntries = false, bool $includeDisqualified = false): Draw
    {
        return DB::transaction(function () use ($raffle, $prize, $fromAllEntries, $includeDisqualified) {
            // One draw at a time per raffle, so two quick clicks can't both
            // take a prize's last slot or pick the same entry.
            $raffle = Raffle::whereKey($raffle->id)->lockForUpdate()->firstOrFail();

            if ($prize->wonDraws()->count() >= $prize->quantity) {
                throw new CannotDrawException('This prize already has all its winners.');
            }

            $eligible = $this->eligibleEntries($raffle, $prize, $fromAllEntries, $includeDisqualified);
            $count = $eligible->count();

            if ($count === 0) {
                if (! $includeDisqualified && $this->eligibleEntries($raffle, $prize, $fromAllEntries, includeDisqualified: true)->exists()) {
                    throw new CannotDrawException('Only disqualified entries are left. Tick "Include disqualified entries" to draw from them.');
                }

                if (! $fromAllEntries && $this->nonWinnersOfRound($raffle, $includeDisqualified)->exists()) {
                    throw new CannotDrawException('Every entry left in this round has already won this prize. Draw another prize, or switch to all entries.');
                }

                throw new CannotDrawException($fromAllEntries
                    ? 'There are no entries left that can win this prize.'
                    : 'There are no non-winning entries left. Start a new round or switch to all entries to continue.');
            }

            $winner = $eligible->orderBy('id')->skip(random_int(0, $count - 1))->firstOrFail();

            $draw = $raffle->draws()->create([
                'prize_id' => $prize->id,
                'entry_id' => $winner->id,
                'round' => $raffle->current_round,
                'status' => DrawStatus::Won,
                'drawn_at' => now(),
            ]);

            if ($raffle->status === RaffleStatus::Draft) {
                $raffle->update(['status' => RaffleStatus::Ongoing]);
            }

            return $draw->setRelation('entry', $winner)->setRelation('prize', $prize);
        });
    }

    /**
     * Start the next round, once every entry that isn't disqualified has won
     * in the current one.
     *
     * @return int The number of the new round.
     *
     * @throws CannotDrawException
     */
    public function startNewRound(Raffle $raffle): int
    {
        return DB::transaction(function () use ($raffle) {
            // Same lock as a draw, so a double click can't skip a round.
            $raffle = Raffle::whereKey($raffle->id)->lockForUpdate()->firstOrFail();

            if ($this->nonWinnersOfRound($raffle)->exists()) {
                throw new CannotDrawException('There are still non-winning entries in this round.');
            }

            if ($raffle->entries()->notDisqualified()->doesntExist()) {
                throw new CannotDrawException('There are no entries to start a new round with.');
            }

            $raffle->increment('current_round');

            return $raffle->current_round;
        });
    }

    /**
     * Mark a winner as disqualified. The draw is kept for the record, and
     * the entry is left out of later draws unless it is reinstated or
     * disqualified entries are included.
     *
     * @throws CannotDrawException
     */
    public function disqualify(Draw $draw): Draw
    {
        if ($draw->status !== DrawStatus::Won) {
            throw new CannotDrawException('This winner has already been disqualified.');
        }

        if ($draw->claimed_at !== null) {
            throw new CannotDrawException('This prize has already been claimed, so the winner can\'t be disqualified.');
        }

        $draw->update([
            'status' => DrawStatus::Disqualified,
            'disqualified_at' => now(),
        ]);

        return $draw;
    }

    /**
     * Let a disqualified entry be drawn again. Its disqualified draws stay
     * in the history and it doesn't get back the prizes it lost.
     *
     * @throws CannotDrawException
     */
    public function reinstate(Entry $entry): void
    {
        if ($entry->activeDisqualifications()->update(['reinstated_at' => now()]) === 0) {
            throw new CannotDrawException('This entry is not disqualified.');
        }
    }

    /**
     * Undo a draw whose animation was cancelled: the draw is deleted, as if
     * it never happened. Only a fresh, unclaimed win can be cancelled, so
     * this can't be used to erase earlier results.
     *
     * @throws CannotDrawException
     */
    public function cancel(Draw $draw): void
    {
        $isFresh = $draw->drawn_at->greaterThan(now()->subSeconds(self::CANCEL_WINDOW_SECONDS));

        if ($draw->status !== DrawStatus::Won || $draw->claimed_at !== null || ! $isFresh) {
            throw new CannotDrawException('This draw can no longer be cancelled.');
        }

        $draw->delete();
    }

    /**
     * @return Builder<Entry>
     */
    public function eligibleEntries(Raffle $raffle, Prize $prize, bool $fromAllEntries, bool $includeDisqualified = false): Builder
    {
        return Entry::query()
            ->whereBelongsTo($raffle)
            ->whereDoesntHave('wonDraws', fn (Builder $query) => $query->whereBelongsTo($prize))
            ->unless($fromAllEntries, fn (Builder $query) => $query->nonWinningInRound($raffle->current_round))
            ->unless($includeDisqualified, fn (Builder $query) => $query->notDisqualified());
    }

    /**
     * Entries that haven't won in the current round, whatever the prize.
     *
     * @return Builder<Entry>
     */
    private function nonWinnersOfRound(Raffle $raffle, bool $includeDisqualified = false): Builder
    {
        return Entry::query()
            ->whereBelongsTo($raffle)
            ->nonWinningInRound($raffle->current_round)
            ->unless($includeDisqualified, fn (Builder $query) => $query->notDisqualified());
    }
}
