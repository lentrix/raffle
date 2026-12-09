<?php

namespace Database\Factories;

use App\Enums\RaffleStatus;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Raffle>
 */
class RaffleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Christmas Party', 'Anniversary', 'Year-End Party', 'Charity Gala', 'Summer Outing']).' Raffle '.fake()->year(),
            'description' => fake()->optional()->sentence(),
            'date' => fake()->dateTimeBetween('-1 month', '+3 months')->format('Y-m-d'),
            'venue' => fake()->optional()->city(),
            'status' => RaffleStatus::Draft,
        ];
    }
}
