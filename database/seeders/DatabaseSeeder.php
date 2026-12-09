<?php

namespace Database\Seeders;

use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a demo user and raffle.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $raffle = Raffle::factory()->for($user)->create([
            'title' => 'Year-End Party Raffle',
            'venue' => 'Main Function Hall',
        ]);

        $prizes = [
            ['name' => 'Electric Fan', 'value' => 1500, 'quantity' => 5],
            ['name' => 'Rice Cooker', 'value' => 2500, 'quantity' => 3],
            ['name' => 'Gift Card', 'value' => 1000, 'quantity' => 5],
            ['name' => 'Air Fryer', 'value' => 4500, 'quantity' => 2],
            ['name' => 'Bicycle', 'value' => 9000, 'quantity' => 1],
            ['name' => 'Smartphone', 'value' => 18000, 'quantity' => 1],
            ['name' => 'Laptop', 'value' => 40000, 'quantity' => 1],
            ['name' => 'Smart TV', 'value' => 55000, 'quantity' => 1],
        ];

        foreach ($prizes as $order => $prize) {
            Prize::factory()->for($raffle)->create([...$prize, 'sort_order' => $order + 1]);
        }

        Entry::factory()
            ->for($raffle)
            ->count(200)
            ->state(new Sequence(fn (Sequence $sequence) => [
                'reference' => sprintf('EMP-%04d', $sequence->index + 1),
            ]))
            ->create();
    }
}
