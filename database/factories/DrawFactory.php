<?php

namespace Database\Factories;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * When passing an existing prize or entry, also pass its raffle_id so the
 * draw, prize and entry all belong to the same raffle.
 *
 * @extends Factory<Draw>
 */
class DrawFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'raffle_id' => Raffle::factory(),
            'prize_id' => fn (array $attributes) => Prize::factory()->state(['raffle_id' => $attributes['raffle_id']]),
            'entry_id' => fn (array $attributes) => Entry::factory()->state(['raffle_id' => $attributes['raffle_id']]),
            'status' => DrawStatus::Won,
            'drawn_at' => now(),
        ];
    }

    public function disqualified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DrawStatus::Disqualified,
            'disqualified_at' => now(),
        ]);
    }
}
