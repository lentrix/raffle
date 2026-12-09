<?php

namespace Database\Factories;

use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prize>
 */
class PrizeFactory extends Factory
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
            'name' => fake()->randomElement(['Smart TV', 'Rice Cooker', 'Bicycle', 'Gift Card', 'Smartphone', 'Laptop', 'Air Fryer', 'Electric Fan']),
            'value' => fake()->optional()->randomFloat(2, 500, 50000),
            'donor' => fake()->optional()->company(),
            'quantity' => 1,
            'sort_order' => 0,
        ];
    }
}
