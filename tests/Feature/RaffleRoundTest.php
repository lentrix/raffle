<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RaffleRoundTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_round_lets_winners_win_once_more_and_keeps_their_prizes(): void
    {
        $raffle = Raffle::factory()->create();
        $winner = Entry::factory()->for($raffle)->create();
        $firstWin = Draw::factory()->for($raffle)->for($winner)->create();
        $prize = Prize::factory()->for($raffle)->create();
        $lastPrize = Prize::factory()->for($raffle)->create();

        $response = $this->startRound($raffle);

        $response->assertRedirect(route('raffles.draws.index', $raffle));
        $response->assertSessionHas('success', 'Round 2 has started. Earlier winners can be drawn again.');
        $this->assertModelExists($firstWin);

        $secondWin = $this->drawFor($raffle, $prize);
        $secondWin->assertCreated();
        $secondWin->assertJsonPath('draw.entry.id', $winner->id);
        $this->assertSame(2, Draw::find($secondWin->json('draw.id'))->round);

        $this->drawFor($raffle, $lastPrize)->assertUnprocessable();
        $this->assertSame(0, $lastPrize->draws()->count());
    }

    public function test_the_draw_page_counts_non_winners_of_the_current_round(): void
    {
        $raffle = Raffle::factory()->create(['current_round' => 2]);
        [$earlierWinner, $currentWinner, $disqualified] = Entry::factory()->for($raffle)->count(3)->create();
        Draw::factory()->for($raffle)->for($earlierWinner)->create(['round' => 1]);
        Draw::factory()->for($raffle)->for($currentWinner)->create(['round' => 2]);
        Draw::factory()->for($raffle)->for($disqualified)->disqualified()->create(['round' => 1]);

        $response = $this->actingAs($raffle->user)->get(route('raffles.draws.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('raffle.current_round', 2)
            ->where('counts', [
                'all' => 2,
                'nonWinning' => 1,
                'allWithDisqualified' => 3,
                'nonWinningWithDisqualified' => 2,
            ])
            ->where('namePools.nonWinning', [$earlierWinner->name])
        );
    }

    public function test_an_entry_cannot_win_the_same_prize_again_in_a_new_round(): void
    {
        $raffle = Raffle::factory()->create(['current_round' => 2]);
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 2]);
        $winner = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($winner)->create(['round' => 1]);

        $response = $this->drawFor($raffle, $prize);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'Every entry left in this round has already won this prize. Draw another prize, or switch to all entries.');
        $this->assertSame(1, $prize->draws()->count());
    }

    public function test_disqualified_entries_stay_out_of_a_new_round_unless_reinstated(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $winner = Entry::factory()->for($raffle)->create();
        $disqualified = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($winner)->create();
        $disqualification = Draw::factory()->for($raffle)->for($disqualified)->disqualified()->create();

        $this->startRound($raffle)->assertSessionHas('success');

        $this->drawFor($raffle, $prize)->assertJsonPath('draw.entry.id', $winner->id);

        $disqualification->update(['reinstated_at' => now()]);
        $nextPrize = Prize::factory()->for($raffle)->create();
        $this->drawFor($raffle, $nextPrize)->assertJsonPath('draw.entry.id', $disqualified->id);
    }

    public function test_a_new_round_cannot_start_while_non_winners_are_left(): void
    {
        $raffle = Raffle::factory()->create();
        Draw::factory()->for($raffle)->create();
        Entry::factory()->for($raffle)->create();

        $response = $this->startRound($raffle);

        $response->assertSessionHas('error', 'There are still non-winning entries in this round.');
        $this->assertSame(1, $raffle->refresh()->current_round);
    }

    public function test_a_new_round_cannot_start_when_every_entry_is_disqualified(): void
    {
        $raffle = Raffle::factory()->create();
        Draw::factory()->for($raffle)->disqualified()->create();

        $response = $this->startRound($raffle);

        $response->assertSessionHas('error', 'There are no entries to start a new round with.');
        $this->assertSame(1, $raffle->refresh()->current_round);
    }

    public function test_other_users_cannot_start_a_new_round(): void
    {
        $raffle = Raffle::factory()->create();
        Draw::factory()->for($raffle)->create();

        $response = $this->actingAs(User::factory()->create())->post(route('raffles.rounds.store', $raffle));

        $response->assertNotFound();
        $this->assertSame(1, $raffle->refresh()->current_round);
    }

    public function test_a_copied_raffle_starts_at_the_first_round(): void
    {
        $raffle = Raffle::factory()->create(['current_round' => 3]);

        $this->actingAs($raffle->user)->post(route('raffles.duplicates.store', $raffle));

        $this->assertSame(1, Raffle::whereKeyNot($raffle->id)->sole()->current_round);
    }

    private function startRound(Raffle $raffle): TestResponse
    {
        return $this->actingAs($raffle->user)
            ->from(route('raffles.draws.index', $raffle))
            ->post(route('raffles.rounds.store', $raffle));
    }

    private function drawFor(Raffle $raffle, Prize $prize): TestResponse
    {
        return $this->actingAs($raffle->user)->postJson(route('raffles.draws.store', $raffle), [
            'prize_id' => $prize->id,
            'pool' => 'non-winning',
        ]);
    }
}
