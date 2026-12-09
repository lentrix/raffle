<?php

namespace App\Models;

use App\Enums\RaffleStatus;
use Database\Factories\RaffleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['title', 'description', 'date', 'venue', 'status', 'logo_path'])]
class Raffle extends Model
{
    /** @use HasFactory<RaffleFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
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
        ];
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
