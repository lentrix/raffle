<?php

namespace Tests\Feature;

use App\Enums\DrawStatus;
use App\Enums\RaffleStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DrawTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_draw_page_lists_prizes_in_order_with_their_winners(): void
    {
        $raffle = Raffle::factory()->create();
        $second = Prize::factory()->for($raffle)->create(['sort_order' => 2]);
        $first = Prize::factory()->for($raffle)->create(['sort_order' => 1]);
        $winner = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        Entry::factory()->for($raffle)->create(['name' => 'Juan Cruz']);
        $disqualified = Entry::factory()->for($raffle)->create(['name' => 'Pedro Reyes']);
        Draw::factory()->for($raffle)->for($second)->for($winner)->create();
        Draw::factory()->for($raffle)->for($second)->for($disqualified)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.draws.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Draw/Index')
            ->where('prizes.0.id', $first->id)
            ->where('prizes.1.id', $second->id)
            ->where('prizes.1.won_draws.0.entry.name', 'Maria Santos')
            ->where('recentWinners.0.entry.name', 'Maria Santos')
            ->where('counts', [
                'all' => 2,
                'nonWinning' => 1,
                'allWithDisqualified' => 3,
                'nonWinningWithDisqualified' => 2,
            ])
            ->where('namePools.nonWinning', ['Juan Cruz'])
            ->has('namePools.all', 2)
            ->has('namePools.nonWinningWithDisqualified', 2)
            ->has('namePools.allWithDisqualified', 3)
        );
    }

    public function test_a_draw_picks_a_non_winning_entry_by_default(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $otherPrize = Prize::factory()->for($raffle)->create();
        $previousWinner = Entry::factory()->for($raffle)->create();
        $nonWinner = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        Draw::factory()->for($raffle)->for($otherPrize)->for($previousWinner)->create();

        $response = $this->drawFor($raffle, $prize);

        $response->assertCreated();
        $response->assertJsonPath('draw.entry.id', $nonWinner->id);
        $response->assertJsonPath('draw.entry.name', 'Maria Santos');

        $draw = Draw::find($response->json('draw.id'));
        $this->assertTrue($draw->prize->is($prize));
        $this->assertTrue($draw->entry->is($nonWinner));
        $this->assertSame(DrawStatus::Won, $draw->status);
    }

    #[DataProvider('pools')]
    public function test_an_entry_disqualified_for_any_prize_is_not_drawn_by_default(string $pool): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $otherPrize = Prize::factory()->for($raffle)->create();
        $entry = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($otherPrize)->for($entry)->disqualified()->create();

        $response = $this->drawFor($raffle, $prize, $pool);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'Only disqualified entries are left. Tick "Include disqualified entries" to draw from them.');
        $this->assertSame(0, $prize->draws()->count());
    }

    #[DataProvider('pools')]
    public function test_a_disqualified_entry_can_be_drawn_when_included(string $pool): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $entry = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($entry)->disqualified()->create();

        $response = $this->drawFor($raffle, $prize, $pool, includeDisqualified: true);

        $response->assertCreated();
        $response->assertJsonPath('draw.entry.id', $entry->id);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pools(): array
    {
        return [
            'non-winning entries' => ['non-winning'],
            'all entries' => ['all'],
        ];
    }

    public function test_including_disqualified_entries_still_leaves_out_winners(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $otherPrize = Prize::factory()->for($raffle)->create();
        $winner = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($winner)->disqualified()->create();
        Draw::factory()->for($raffle)->for($otherPrize)->for($winner)->create();

        $response = $this->drawFor($raffle, $prize, includeDisqualified: true);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'There are no non-winning entries left. Start a new round or switch to all entries to continue.');
    }

    public function test_drawing_from_all_entries_lets_a_winner_win_another_prize(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $otherPrize = Prize::factory()->for($raffle)->create();
        $previousWinner = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($otherPrize)->for($previousWinner)->create();

        $response = $this->drawFor($raffle, $prize, 'all');

        $response->assertJsonPath('draw.entry.id', $previousWinner->id);
    }

    public function test_drawing_from_all_entries_never_picks_the_same_prizes_winner_again(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 2]);
        $winner = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($winner)->create();

        $response = $this->drawFor($raffle, $prize, 'all');

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'There are no entries left that can win this prize.');
        $this->assertSame(1, $prize->draws()->count());
    }

    public function test_each_winner_of_a_prize_is_a_different_entry(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 3]);
        $entries = Entry::factory()->for($raffle)->count(3)->create();

        $this->drawFor($raffle, $prize)->assertCreated();
        $this->drawFor($raffle, $prize)->assertCreated();
        $this->drawFor($raffle, $prize)->assertCreated();

        $this->assertEqualsCanonicalizing($entries->modelKeys(), $prize->draws()->pluck('entry_id')->all());
    }

    public function test_a_prize_with_all_its_winners_cannot_be_drawn(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 1]);
        Draw::factory()->for($raffle)->for($prize)->create();
        Entry::factory()->for($raffle)->create();

        $response = $this->drawFor($raffle, $prize);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'This prize already has all its winners.');
        $this->assertSame(1, $prize->draws()->count());
    }

    public function test_a_disqualified_winner_frees_the_prize_slot(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 1]);
        Draw::factory()->for($raffle)->for($prize)->disqualified()->create();
        Entry::factory()->for($raffle)->create();

        $response = $this->drawFor($raffle, $prize);

        $response->assertCreated();
    }

    public function test_drawing_fails_when_no_non_winning_entries_are_left(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();

        $response = $this->drawFor($raffle, $prize);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'There are no non-winning entries left. Start a new round or switch to all entries to continue.');
        $this->assertDatabaseCount('draws', 0);
    }

    public function test_the_first_draw_marks_a_draft_raffle_as_ongoing(): void
    {
        $raffle = Raffle::factory()->create(['status' => RaffleStatus::Draft]);
        $prize = Prize::factory()->for($raffle)->create();
        Entry::factory()->for($raffle)->create();

        $this->drawFor($raffle, $prize)->assertCreated();

        $this->assertSame(RaffleStatus::Ongoing, $raffle->refresh()->status);
    }

    public function test_a_prize_from_another_raffle_cannot_be_drawn(): void
    {
        $raffle = Raffle::factory()->create();
        Entry::factory()->for($raffle)->create();
        $otherRafflesPrize = Prize::factory()->create();

        $response = $this->drawFor($raffle, $otherRafflesPrize);

        $response->assertJsonValidationErrors(['prize_id' => 'The selected prize id is invalid.']);
        $this->assertDatabaseCount('draws', 0);
    }

    public function test_other_users_cannot_draw(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        Entry::factory()->for($raffle)->create();

        $response = $this->actingAs(User::factory()->create())->postJson(route('raffles.draws.store', $raffle), [
            'prize_id' => $prize->id,
            'pool' => 'non-winning',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('draws', 0);
    }

    private function drawFor(Raffle $raffle, Prize $prize, string $pool = 'non-winning', ?bool $includeDisqualified = null): TestResponse
    {
        return $this->actingAs($raffle->user)->postJson(route('raffles.draws.store', $raffle), [
            'prize_id' => $prize->id,
            'pool' => $pool,
            ...($includeDisqualified === null ? [] : ['include_disqualified' => $includeDisqualified]),
        ]);
    }
}
