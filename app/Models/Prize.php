<?php

namespace App\Models;

use App\Enums\DrawStatus;
use Database\Factories\PrizeFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'value', 'donor', 'photo_path', 'quantity', 'sort_order'])]
#[Appends(['photo_url'])]
class Prize extends Model
{
    /** @use HasFactory<PrizeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'quantity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Public URL of the prize photo, or null when there is none.
     *
     * @return Attribute<?string, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
        );
    }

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
     * Active winners of this prize (disqualified draws excluded).
     *
     * @return HasMany<Draw, $this>
     */
    public function wonDraws(): HasMany
    {
        return $this->draws()->where('status', DrawStatus::Won);
    }

    /**
     * How many more winners this prize needs. Load withCount('wonDraws')
     * first when calling this for many prizes, to avoid a query per prize.
     */
    public function remainingSlots(): int
    {
        $won = $this->won_draws_count ?? $this->wonDraws()->count();

        return max(0, $this->quantity - $won);
    }
}
