<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrawCancelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_draw_can_be_cancelled_and_leaves_no_record(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 1]);
        $entry = Entry::factory()->for($raffle)->create();
        $draw = Draw::factory()->for($raffle)->for($prize)->for($entry)->create(['drawn_at' => now()]);

        $response = $this->actingAs($raffle->user)->deleteJson(route('raffles.draws.destroy', [$raffle, $draw]));

        $response->assertNoContent();
        $this->assertModelMissing($draw);
        $this->assertSame(1, $prize->remainingSlots());
        $this->assertTrue(Entry::nonWinning()->whereKey($entry->id)->exists());
    }

    public function test_a_draw_older_than_the_cancel_window_cannot_be_cancelled(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create(['drawn_at' => now()->subSeconds(121)]);

        $response = $this->actingAs($raffle->user)->deleteJson(route('raffles.draws.destroy', [$raffle, $draw]));

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'This draw can no longer be cancelled.');
        $this->assertModelExists($draw);
    }

    public function test_a_disqualified_or_claimed_draw_cannot_be_cancelled(): void
    {
        $raffle = Raffle::factory()->create();
        $disqualified = Draw::factory()->for($raffle)->disqualified()->create(['drawn_at' => now()]);
        $claimed = Draw::factory()->for($raffle)->create(['drawn_at' => now(), 'claimed_at' => now()]);

        $this->actingAs($raffle->user)->deleteJson(route('raffles.draws.destroy', [$raffle, $disqualified]))
            ->assertUnprocessable();
        $this->actingAs($raffle->user)->deleteJson(route('raffles.draws.destroy', [$raffle, $claimed]))
            ->assertUnprocessable();

        $this->assertModelExists($disqualified);
        $this->assertModelExists($claimed);
    }

    public function test_other_users_cannot_cancel_a_draw(): void
    {
        $raffle = Raffle::factory()->create();
        $draw = Draw::factory()->for($raffle)->create(['drawn_at' => now()]);

        $response = $this->actingAs(User::factory()->create())->deleteJson(route('raffles.draws.destroy', [$raffle, $draw]));

        $response->assertNotFound();
        $this->assertModelExists($draw);
    }
}
