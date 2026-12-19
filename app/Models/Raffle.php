<?php

namespace App\Models;

use App\Enums\RaffleStatus;
use Database\Factories\RaffleFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'date', 'venue', 'status', 'logo_path'])]
#[Appends(['logo_url'])]
class Raffle extends Model
{
    /** @use HasFactory<RaffleFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'current_round' => 1,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'status' => RaffleStatus::class,
            'current_round' => 'integer',
        ];
    }

    /**
     * Public URL of the raffle's logo or banner, or null when there is none.
     *
     * @return Attribute<?string, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Prize, $this>
     */
    public function prizes(): HasMany
    {
        return $this->hasMany(Prize::class);
    }

    /**
     * @return HasMany<Entry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    /**
     * @return HasMany<Draw, $this>
     */
    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }

    /**
     * The prizes in drawing order, each with its active winners in the order
     * they were drawn.
     *
     * @return Collection<int, Prize>
     */
    public function prizesWithWinners(): Collection
    {
        return $this->prizes()
            ->withCount('wonDraws')
            ->with(['wonDraws' => fn ($query) => $query
                ->with('entry:id,name,reference,description')
                ->orderBy('drawn_at')
                ->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Add many entries at once, in batches of plain inserts.
     *
     * @param  iterable<array{name: string, reference?: ?string, description?: ?string}>  $entries
     * @return int The number of entries added.
     */
    public function addEntries(iterable $entries): int
    {
        $now = now();

        $rows = collect($entries)->map(fn (array $entry) => [
            'raffle_id' => $this->id,
            'name' => $entry['name'],
            'reference' => $entry['reference'] ?? null,
            'description' => $entry['description'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::transaction(function () use ($rows) {
            $rows->chunk(500)->each(fn ($chunk) => Entry::insert($chunk->values()->all()));
        });

        return $rows->count();
    }
}
