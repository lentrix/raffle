<?php

namespace Tests\Feature;

use App\Enums\RaffleStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RaffleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get('/raffles');

        $response->assertRedirect('/login');
    }

    public function test_home_page_redirects_to_the_raffle_list(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect('/raffles');
    }

    public function test_raffle_list_shows_only_the_users_own_raffles(): void
    {
        $user = User::factory()->create();
        $ownRaffle = Raffle::factory()->for($user)->create();
        Raffle::factory()->create();

        $response = $this->actingAs($user)->get('/raffles');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Raffles/Index')
            ->has('raffles.data', 1)
            ->where('raffles.data.0.id', $ownRaffle->id)
        );
    }

    public function test_raffle_list_includes_prize_and_entry_counts(): void
    {
        $user = User::factory()->create();
        $raffle = Raffle::factory()->for($user)->create();
        Prize::factory()->for($raffle)->count(2)->create();
        Entry::factory()->for($raffle)->count(3)->create();

        $response = $this->actingAs($user)->get('/raffles');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('raffles.data.0.prizes_count', 2)
            ->where('raffles.data.0.entries_count', 3)
        );
    }

    public function test_user_can_create_a_raffle(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/raffles', [
            'title' => 'Year-End Party Raffle',
            'date' => '2026-12-20',
            'venue' => 'Main Hall',
            'description' => 'Annual staff raffle',
        ]);

        $raffle = Raffle::sole();
        $response->assertRedirect(route('raffles.show', $raffle));

        $this->assertTrue($raffle->user->is($user));
        $this->assertSame('Year-End Party Raffle', $raffle->title);
        $this->assertSame('2026-12-20', $raffle->date->toDateString());
        $this->assertSame('Main Hall', $raffle->venue);
        $this->assertSame(RaffleStatus::Draft, $raffle->status);
    }

    public function test_creating_a_raffle_requires_a_title_and_a_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/raffles', []);

        $response->assertSessionHasErrors([
            'title' => 'The title field is required.',
            'date' => 'The date field is required.',
        ]);
        $this->assertDatabaseCount('raffles', 0);
    }

    public function test_owner_can_view_their_raffle(): void
    {
        $user = User::factory()->create();
        $raffle = Raffle::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('raffles.show', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Raffles/Show')
            ->where('raffle.id', $raffle->id)
        );
    }

    public function test_owner_can_update_their_raffle(): void
    {
        $user = User::factory()->create();
        $raffle = Raffle::factory()->for($user)->create();

        $response = $this->actingAs($user)->put(route('raffles.update', $raffle), [
            'title' => 'Renamed Raffle',
            'date' => '2027-01-15',
            'venue' => null,
            'description' => null,
            'status' => 'ongoing',
        ]);

        $response->assertRedirect(route('raffles.show', $raffle));

        $raffle->refresh();
        $this->assertSame('Renamed Raffle', $raffle->title);
        $this->assertSame('2027-01-15', $raffle->date->toDateString());
        $this->assertNull($raffle->venue);
        $this->assertSame(RaffleStatus::Ongoing, $raffle->status);
    }

    public function test_updating_a_raffle_rejects_an_unknown_status(): void
    {
        $user = User::factory()->create();
        $raffle = Raffle::factory()->for($user)->create();

        $response = $this->actingAs($user)->put(route('raffles.update', $raffle), [
            'title' => $raffle->title,
            'date' => '2027-01-15',
            'status' => 'cancelled',
        ]);

        $response->assertSessionHasErrors(['status' => 'The selected status is invalid.']);
        $this->assertSame(RaffleStatus::Draft, $raffle->refresh()->status);
    }

    public function test_deleting_a_raffle_deletes_its_prizes_entries_and_draws(): void
    {
        $user = User::factory()->create();
        $raffle = Raffle::factory()->for($user)->create();
        $draw = Draw::factory()->for($raffle)->create();

        $response = $this->actingAs($user)->delete(route('raffles.destroy', $raffle));

        $response->assertRedirect(route('raffles.index'));

        $this->assertModelMissing($raffle);
        $this->assertModelMissing($draw);
        $this->assertDatabaseCount('prizes', 0);
        $this->assertDatabaseCount('entries', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function raffleEndpoints(): array
    {
        return [
            'show' => ['get', 'raffles.show'],
            'edit' => ['get', 'raffles.edit'],
            'update' => ['put', 'raffles.update'],
            'destroy' => ['delete', 'raffles.destroy'],
        ];
    }

    #[DataProvider('raffleEndpoints')]
    public function test_other_users_raffles_are_not_found(string $method, string $route): void
    {
        $raffle = Raffle::factory()->create(['title' => 'Original Title']);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->{$method}(route($route, $raffle), [
            'title' => 'Hijacked',
            'date' => '2027-01-15',
            'status' => 'completed',
        ]);

        $response->assertNotFound();
        $this->assertModelExists($raffle);
        $this->assertSame('Original Title', $raffle->refresh()->title);
    }
}
