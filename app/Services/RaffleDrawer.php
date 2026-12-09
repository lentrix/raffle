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
 *   active win. Entries whose only draws were disqualified count as
 *   non-winning.
 * - When drawing from all entries, an entry may win more than one prize,
 *   but not the same prize twice.
 * - A prize can be drawn until it has as many active winners as its
 *   quantity. Disqualifying a winner frees that slot.
 */
class RaffleDrawer
{
    /**
     * Draw one winner for the prize.
     *
     * @throws CannotDrawException
     */
    public function draw(Raffle $raffle, Prize $prize, bool $fromAllEntries = false): Draw
    {
        return DB::transaction(function () use ($raffle, $prize, $fromAllEntries) {
            // One draw at a time per raffle, so two quick clicks can't both
            // take a prize's last slot or pick the same entry.
            Raffle::whereKey($raffle->id)->lockForUpdate()->first();

            if ($prize->wonDraws()->count() >= $prize->quantity) {
                throw new CannotDrawException('This prize already has all its winners.');
            }

            $eligible = $this->eligibleEntries($raffle, $prize, $fromAllEntries);
            $count = $eligible->count();

            if ($count === 0) {
                throw new CannotDrawException($fromAllEntries
                    ? 'There are no entries left that can win this prize.'
                    : 'There are no non-winning entries left. Switch to drawing from all entries to continue.');
            }

            $winner = $eligible->orderBy('id')->skip(random_int(0, $count - 1))->firstOrFail();

            $draw = $raffle->draws()->create([
                'prize_id' => $prize->id,
                'entry_id' => $winner->id,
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
     * Mark a winner as disqualified. The draw is kept for the record, and
     * the entry stays eligible for later draws.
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
     * @return Builder<Entry>
     */
    public function eligibleEntries(Raffle $raffle, Prize $prize, bool $fromAllEntries): Builder
    {
        return Entry::query()
            ->whereBelongsTo($raffle)
            ->when(
                $fromAllEntries,
                fn (Builder $query) => $query->whereDoesntHave('wonDraws', fn (Builder $query) => $query->whereBelongsTo($prize)),
                fn (Builder $query) => $query->nonWinning(),
            );
    }
}
