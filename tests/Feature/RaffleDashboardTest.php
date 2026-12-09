<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RaffleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_shows_the_raffles_draw_statistics(): void
    {
        $raffle = Raffle::factory()->create();
        $tv = Prize::factory()->for($raffle)->create(['quantity' => 1, 'sort_order' => 1]);
        $giftCard = Prize::factory()->for($raffle)->create(['quantity' => 3, 'sort_order' => 2]);
        [$first, $second, $third] = Entry::factory()->for($raffle)->count(4)->create();
        Draw::factory()->for($raffle)->for($tv)->for($first)->create(['claimed_at' => now()]);
        Draw::factory()->for($raffle)->for($giftCard)->for($second)->create();
        Draw::factory()->for($raffle)->for($giftCard)->for($third)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.show', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Raffles/Show')
            ->where('stats', [
                'entries' => 4,
                'nonWinning' => 2,
                'prizes' => 2,
                'prizesToDraw' => 1,
                'winnerSlots' => 4,
                'winners' => 2,
                'claimed' => 1,
                'disqualified' => 1,
            ])
            ->where('prizes.0.id', $tv->id)
            ->where('prizes.1.won_draws_count', 1)
        );
    }
}
