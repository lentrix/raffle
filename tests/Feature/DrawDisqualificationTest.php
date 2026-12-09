<?php

namespace Tests\Feature;

use App\Enums\DrawStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrawDisqualificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_disqualify_a_winner(): void
    {
        $this->freezeSecond();
        $raffle = Raffle::factory()->create();
        $entry = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        $draw = Draw::factory()->for($raffle)->for($entry)->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.draws.index', $raffle))
            ->post(route('raffles.draws.disqualification.store', [$raffle, $draw]));

        $response->assertRedirect(route('raffles.draws.index', $raffle));
        $response->assertSessionHas('success', 'Maria Santos was disqualified. The prize can be drawn again.');

        $draw->refresh();
        $this->assertSame(DrawStatus::Disqualified, $draw->status);
        $this->assertTrue($draw->disqualified_at->equalTo(now()));
    }

    public function test_a_winner_cannot_be_disqualified_twice(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->disqualified()->create(['disqualified_at' => '2026-12-01 10:00:00']);

        $response = $this->actingAs($raffle->user)->post(route('raffles.draws.disqualification.store', [$raffle, $draw]));

        $response->assertSessionHas('error', 'This winner has already been disqualified.');
        $this->assertSame('2026-12-01 10:00:00', $draw->refresh()->disqualified_at->toDateTimeString());
    }

    public function test_other_users_cannot_disqualify_a_winner(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('raffles.draws.disqualification.store', [$raffle, $draw]));

        $response->assertNotFound();
        $this->assertSame(DrawStatus::Won, $draw->refresh()->status);
    }

    public function test_a_draw_cannot_be_disqualified_through_another_raffle(): void
    {
        $user = User::factory()->create();
        $ownRaffle = Raffle::factory()->for($user)->create();
        $otherDraw = Draw::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('raffles.draws.disqualification.store', [$ownRaffle, $otherDraw]));

        $response->assertNotFound();
        $this->assertSame(DrawStatus::Won, $otherDraw->refresh()->status);
    }
}
