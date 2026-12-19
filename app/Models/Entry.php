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
     * Entries that were never disqualified, for any prize of the raffle.
     */
    #[Scope]
    protected function notDisqualified(Builder $query): void
    {
        $query->whereDoesntHave('draws', fn (Builder $query) => $query->where('status', DrawStatus::Disqualified));
    }
}
