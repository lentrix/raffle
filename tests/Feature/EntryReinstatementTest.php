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

class EntryReinstatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reinstated_entry_can_be_drawn_again_by_default(): void
    {
        $this->freezeSecond();
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $otherPrize = Prize::factory()->for($raffle)->create();
        $entry = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        $draws = collect([$prize, $otherPrize])->map(
            fn (Prize $prize) => Draw::factory()->for($raffle)->for($prize)->for($entry)->disqualified()->create(),
        );

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.entries.index', $raffle))
            ->post(route('raffles.entries.reinstatement.store', [$raffle, $entry]));

        $response->assertRedirect(route('raffles.entries.index', $raffle));
        $response->assertSessionHas('success', 'Maria Santos was reinstated and can be drawn again.');

        foreach ($draws as $draw) {
            $draw->refresh();
            $this->assertSame(DrawStatus::Disqualified, $draw->status);
            $this->assertTrue($draw->reinstated_at->equalTo(now()));
        }

        $this->postJson(route('raffles.draws.store', $raffle), ['prize_id' => $prize->id, 'pool' => 'non-winning'])
            ->assertCreated()
            ->assertJsonPath('draw.entry.id', $entry->id);
    }

    public function test_an_entry_disqualified_again_after_reinstatement_is_left_out(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $entry = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($entry)->disqualified()->create(['reinstated_at' => now()]);
        Draw::factory()->for($raffle)->for($prize)->for($entry)->disqualified()->create();

        $response = $this->actingAs($raffle->user)
            ->postJson(route('raffles.draws.store', $raffle), ['prize_id' => $prize->id, 'pool' => 'non-winning']);

        $response->assertUnprocessable();
        $this->assertSame(2, $entry->draws()->count());
    }

    public function test_the_entry_list_shows_which_entries_are_disqualified(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['name' => 'Bicycle']);
        $disqualified = Entry::factory()->for($raffle)->create(['name' => 'Ana']);
        $reinstated = Entry::factory()->for($raffle)->create(['name' => 'Ben']);
        Draw::factory()->for($raffle)->for($prize)->for($disqualified)->disqualified()->create();
        Draw::factory()->for($raffle)->for($prize)->for($reinstated)->disqualified()->create(['reinstated_at' => now()]);

        $response = $this->actingAs($raffle->user)->get(route('raffles.entries.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('entries.data.0.active_disqualifications.0.prize.name', 'Bicycle')
            ->has('entries.data.1.active_disqualifications', 0)
        );
    }

    public function test_an_entry_that_is_not_disqualified_cannot_be_reinstated(): void
    {
        $raffle = Raffle::factory()->create();
        $entry = Entry::factory()->for($raffle)->create();
        $win = Draw::factory()->for($raffle)->for($entry)->create();

        $response = $this->actingAs($raffle->user)
            ->post(route('raffles.entries.reinstatement.store', [$raffle, $entry]));

        $response->assertSessionHas('error', 'This entry is not disqualified.');
        $this->assertNull($win->refresh()->reinstated_at);
    }

    public function test_other_users_cannot_reinstate_an_entry(): void
    {
        $draw = Draw::factory()->disqualified()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('raffles.entries.reinstatement.store', [$draw->raffle, $draw->entry]));

        $response->assertNotFound();
        $this->assertNull($draw->refresh()->reinstated_at);
    }

    public function test_an_entry_cannot_be_reinstated_through_another_raffle(): void
    {
        $ownRaffle = Raffle::factory()->create();
        $draw = Draw::factory()->disqualified()->create();

        $response = $this->actingAs($ownRaffle->user)
            ->post(route('raffles.entries.reinstatement.store', [$ownRaffle, $draw->entry]));

        $response->assertNotFound();
        $this->assertNull($draw->refresh()->reinstated_at);
    }
}
