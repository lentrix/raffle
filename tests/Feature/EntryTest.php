<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_entries_can_be_searched_by_name_or_reference(): void
    {
        $raffle = Raffle::factory()->create();
        $byName = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        $byReference = Entry::factory()->for($raffle)->create(['name' => 'Juan Cruz', 'reference' => 'SANTOS-01']);
        Entry::factory()->for($raffle)->create(['name' => 'Pedro Reyes']);

        $response = $this->actingAs($raffle->user)->get(route('raffles.entries.index', [$raffle, 'search' => 'santos']));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Entries/Index')
            ->has('entries.data', 2)
            ->where('entries.data.0.id', $byReference->id)
            ->where('entries.data.1.id', $byName->id)
        );
    }

    public function test_entries_can_be_filtered_to_winners_or_non_winners(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['name' => 'Bicycle']);
        $winner = Entry::factory()->for($raffle)->create();
        $nonWinner = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->for($winner)->create();

        $winners = $this->actingAs($raffle->user)->get(route('raffles.entries.index', [$raffle, 'status' => 'winners']));
        $nonWinners = $this->actingAs($raffle->user)->get(route('raffles.entries.index', [$raffle, 'status' => 'non-winners']));

        $winners->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.id', $winner->id)
            ->where('entries.data.0.won_draws.0.prize.name', 'Bicycle')
            ->where('counts', ['all' => 2, 'winners' => 1, 'non-winners' => 1])
        );
        $nonWinners->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.id', $nonWinner->id)
        );
    }

    public function test_owner_can_add_an_entry(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.entries.index', $raffle))
            ->post(route('raffles.entries.store', $raffle), [
                'name' => 'Juan Dela Cruz',
                'reference' => 'EMP-0001',
                'description' => 'Sales',
            ]);

        $response->assertRedirect(route('raffles.entries.index', $raffle));

        $entry = $raffle->entries()->sole();
        $this->assertSame('Juan Dela Cruz', $entry->name);
        $this->assertSame('EMP-0001', $entry->reference);
        $this->assertSame('Sales', $entry->description);
    }

    public function test_a_reference_must_be_unique_within_the_raffle_only(): void
    {
        $raffle = Raffle::factory()->create();
        Entry::factory()->for($raffle)->create(['reference' => 'EMP-0001']);
        Entry::factory()->create(['reference' => 'EMP-0002']);

        $duplicate = $this->actingAs($raffle->user)->post(route('raffles.entries.store', $raffle), [
            'name' => 'Maria Santos',
            'reference' => 'EMP-0001',
        ]);

        $duplicate->assertSessionHasErrors([
            'reference' => 'Another entry in this raffle already has this reference.',
        ]);

        $usedInOtherRaffle = $this->actingAs($raffle->user)->post(route('raffles.entries.store', $raffle), [
            'name' => 'Pedro Reyes',
            'reference' => 'EMP-0002',
        ]);

        $usedInOtherRaffle->assertSessionHasNoErrors();
        $this->assertSame(['EMP-0001', 'EMP-0002'], $raffle->entries()->orderBy('reference')->pluck('reference')->all());
    }

    public function test_an_entry_keeps_its_own_reference_when_updated(): void
    {
        $raffle = Raffle::factory()->create();
        $entry = Entry::factory()->for($raffle)->create(['name' => 'Juan', 'reference' => 'EMP-0001']);

        $response = $this->actingAs($raffle->user)->put(route('raffles.entries.update', [$raffle, $entry]), [
            'name' => 'Juan Dela Cruz',
            'reference' => 'EMP-0001',
        ]);

        $response->assertRedirect(route('raffles.entries.index', $raffle));
        $this->assertSame('Juan Dela Cruz', $entry->refresh()->name);
    }

    public function test_owner_can_delete_an_entry_that_has_not_been_drawn(): void
    {
        $raffle = Raffle::factory()->create();
        $entry = Entry::factory()->for($raffle)->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.entries.index', $raffle))
            ->delete(route('raffles.entries.destroy', [$raffle, $entry]));

        $response->assertRedirect(route('raffles.entries.index', $raffle));
        $this->assertModelMissing($entry);
    }

    public function test_an_entry_that_has_been_drawn_cannot_be_deleted(): void
    {
        $raffle = Raffle::factory()->create();
        $entry = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($entry)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->delete(route('raffles.entries.destroy', [$raffle, $entry]));

        $response->assertSessionHas('error', 'This entry has already been drawn, so it can\'t be deleted.');
        $this->assertModelExists($entry);
    }

    public function test_other_users_cannot_see_a_raffles_entries(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('raffles.entries.index', $raffle));

        $response->assertNotFound();
    }
}
