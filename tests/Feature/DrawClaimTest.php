<?php

namespace Tests\Feature;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrawClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_winner_can_be_marked_as_having_claimed_the_prize(): void
    {
        $this->freezeSecond();
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.winners.index', $raffle))
            ->post(route('raffles.draws.claim.store', [$raffle, $draw]));

        $response->assertRedirect(route('raffles.winners.index', $raffle));
        $this->assertTrue($draw->refresh()->claimed_at->equalTo(now()));
    }

    public function test_a_claim_can_be_undone(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create(['claimed_at' => now()]);

        $this->actingAs($raffle->user)->delete(route('raffles.draws.claim.destroy', [$raffle, $draw]));

        $this->assertNull($draw->refresh()->claimed_at);
    }

    public function test_a_disqualified_draw_cannot_be_claimed(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.draws.claim.store', [$raffle, $draw]));

        $response->assertSessionHas('error', 'Only winners can claim a prize.');
        $this->assertNull($draw->refresh()->claimed_at);
    }

    public function test_a_winner_who_claimed_the_prize_cannot_be_disqualified(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create(['claimed_at' => now()]);

        $response = $this->actingAs($raffle->user)->post(route('raffles.draws.disqualification.store', [$raffle, $draw]));

        $response->assertSessionHas('error', 'This prize has already been claimed, so the winner can\'t be disqualified.');
        $this->assertSame(DrawStatus::Won, $draw->refresh()->status);
    }

    public function test_other_users_cannot_mark_a_claim(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create();

        $response = $this->actingAs(User::factory()->create())->post(route('raffles.draws.claim.store', [$raffle, $draw]));

        $response->assertNotFound();
        $this->assertNull($draw->refresh()->claimed_at);
    }
}
