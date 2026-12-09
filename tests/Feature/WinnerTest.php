<?php

namespace Tests\Feature;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WinnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_winners_are_listed_by_prize_without_disqualified_draws(): void
    {
        $raffle = Raffle::factory()->create();
        $bicycle = Prize::factory()->for($raffle)->create(['sort_order' => 2]);
        $fan = Prize::factory()->for($raffle)->create(['sort_order' => 1]);
        $winner = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        $disqualified = Entry::factory()->for($raffle)->create(['name' => 'Pedro Reyes']);
        Draw::factory()->for($raffle)->for($bicycle)->for($disqualified)->disqualified()->create();
        Draw::factory()->for($raffle)->for($bicycle)->for($winner)->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.winners.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Winners/Index')
            ->where('prizes.0.id', $fan->id)
            ->has('prizes.0.won_draws', 0)
            ->where('prizes.1.id', $bicycle->id)
            ->has('prizes.1.won_draws', 1)
            ->where('prizes.1.won_draws.0.entry.name', 'Maria Santos')
        );
    }

    public function test_the_draw_history_includes_disqualified_draws_newest_first(): void
    {
        $raffle = Raffle::factory()->create();
        $older = Draw::factory()->for($raffle)->disqualified()->create(['drawn_at' => now()->subMinutes(5)]);
        $newer = Draw::factory()->for($raffle)->create(['drawn_at' => now()]);

        $response = $this->actingAs($raffle->user)->get(route('raffles.draw-history.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Winners/History')
            ->where('draws.data.0.id', $newer->id)
            ->where('draws.data.1.id', $older->id)
            ->where('draws.data.1.status', DrawStatus::Disqualified->value)
        );
    }

    public function test_other_users_cannot_see_the_winners(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('raffles.winners.index', $raffle));

        $response->assertNotFound();
    }
}
