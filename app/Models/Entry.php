<?php

namespace App\Models;

use App\Enums\DrawStatus;
use Database\Factories\EntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'reference', 'description'])]
class Entry extends Model
{
    /** @use HasFactory<EntryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Raffle, $this>
     */
    public function raffle(): BelongsTo
    {
        return $this->belongsTo(Raffle::class);
    }

    /**
     * @return HasMany<Draw, $this>
     */
    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }

    /**
     * Active wins of this entry (disqualified draws excluded).
     *
     * @return HasMany<Draw, $this>
     */
    public function wonDraws(): HasMany
    {
        return $this->draws()->where('status', DrawStatus::Won);
    }

    /**
     * Disqualified draws of this entry that still keep it out of later
     * draws (those from before a reinstatement excluded).
     *
     * @return HasMany<Draw, $this>
     */
    public function activeDisqualifications(): HasMany
    {
        return $this->draws()->where('status', DrawStatus::Disqualified)->whereNull('reinstated_at');
    }

    /**
     * Entries with at least one active win.
     */
    #[Scope]
    protected function winning(Builder $query): void
    {
        $query->whereHas('wonDraws');
    }

    /**
     * Entries without an active win. An entry whose only draws were
     * disqualified counts as non-winning.
     */
    #[Scope]
    protected function nonWinning(Builder $query): void
    {
        $query->whereDoesntHave('wonDraws');
    }

    /**
     * Entries without an active win in the given round of the raffle.
     */
    #[Scope]
    protected function nonWinningInRound(Builder $query, int $round): void
    {
        $query->whereDoesntHave('wonDraws', fn (Builder $query) => $query->where('round', $round));
    }

    /**
     * Entries that aren't disqualified, for any prize of the raffle. A
     * reinstated entry no longer counts as disqualified.
     */
    #[Scope]
    protected function notDisqualified(Builder $query): void
    {
        $query->whereDoesntHave('activeDisqualifications');
    }
}
