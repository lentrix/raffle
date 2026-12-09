<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrizeTest extends TestCase
{
    use RefreshDatabase;

    public function test_prize_list_is_in_drawing_order_with_winner_counts(): void
    {
        $raffle = Raffle::factory()->create();
        $second = Prize::factory()->for($raffle)->create(['sort_order' => 2, 'quantity' => 3]);
        $first = Prize::factory()->for($raffle)->create(['sort_order' => 1]);
        Draw::factory()->for($raffle)->for($second)->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.prizes.index', $raffle));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Prizes/Index')
            ->where('prizes.0.id', $first->id)
            ->where('prizes.1.id', $second->id)
            ->where('prizes.1.won_draws_count', 1)
        );
    }

    public function test_owner_can_add_a_prize_with_a_photo(): void
    {
        Storage::fake('public');
        $raffle = Raffle::factory()->create();
        Prize::factory()->for($raffle)->create(['name' => 'Bicycle', 'sort_order' => 4]);

        $response = $this->actingAs($raffle->user)->post(route('raffles.prizes.store', $raffle), [
            'name' => 'Smart TV',
            'value' => '55000',
            'donor' => 'ACME Corp',
            'quantity' => '2',
            'photo' => UploadedFile::fake()->image('tv.jpg'),
        ]);

        $response->assertRedirect(route('raffles.prizes.index', $raffle));

        $prize = $raffle->prizes()->where('name', 'Smart TV')->sole();
        $this->assertSame('55000.00', $prize->value);
        $this->assertSame('ACME Corp', $prize->donor);
        $this->assertSame(2, $prize->quantity);
        $this->assertSame(5, $prize->sort_order);
        Storage::disk('public')->assertExists($prize->photo_path);
    }

    public function test_adding_a_prize_requires_a_name_and_a_quantity_of_at_least_one(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.prizes.store', $raffle), [
            'name' => '',
            'quantity' => '0',
        ]);

        $response->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'quantity' => 'The quantity field must be at least 1.',
        ]);
        $this->assertDatabaseCount('prizes', 0);
    }

    public function test_prize_photo_must_be_an_image(): void
    {
        Storage::fake('public');
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.prizes.store', $raffle), [
            'name' => 'Smart TV',
            'quantity' => '1',
            'photo' => UploadedFile::fake()->create('tv.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors(['photo' => 'The photo field must be an image.']);
        $this->assertDatabaseCount('prizes', 0);
    }

    public function test_replacing_a_prize_photo_deletes_the_old_one(): void
    {
        Storage::fake('public');
        $raffle = Raffle::factory()->create();
        $oldPhoto = UploadedFile::fake()->image('old.jpg')->store('prizes', 'public');
        $prize = Prize::factory()->for($raffle)->create(['photo_path' => $oldPhoto]);

        $response = $this->actingAs($raffle->user)->put(route('raffles.prizes.update', [$raffle, $prize]), [
            'name' => 'Laptop',
            'quantity' => '1',
            'photo' => UploadedFile::fake()->image('new.png'),
        ]);

        $response->assertRedirect(route('raffles.prizes.index', $raffle));

        $prize->refresh();
        $this->assertSame('Laptop', $prize->name);
        $this->assertNotSame($oldPhoto, $prize->photo_path);
        Storage::disk('public')->assertExists($prize->photo_path);
        Storage::disk('public')->assertMissing($oldPhoto);
    }

    public function test_owner_can_remove_a_prize_photo(): void
    {
        Storage::fake('public');
        $raffle = Raffle::factory()->create();
        $photo = UploadedFile::fake()->image('tv.jpg')->store('prizes', 'public');
        $prize = Prize::factory()->for($raffle)->create(['photo_path' => $photo]);

        $this->actingAs($raffle->user)->put(route('raffles.prizes.update', [$raffle, $prize]), [
            'name' => $prize->name,
            'quantity' => '1',
            'remove_photo' => '1',
        ]);

        $this->assertNull($prize->refresh()->photo_path);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_quantity_cannot_be_lowered_below_the_prizes_winners(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 3]);
        Draw::factory()->for($raffle)->for($prize)->count(2)->create();
        Draw::factory()->for($raffle)->for($prize)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->put(route('raffles.prizes.update', [$raffle, $prize]), [
            'name' => $prize->name,
            'quantity' => '1',
        ]);

        $response->assertSessionHasErrors([
            'quantity' => 'This prize already has 2 winners, so the quantity must be at least that.',
        ]);
        $this->assertSame(3, $prize->refresh()->quantity);
    }

    public function test_owner_can_delete_a_prize_that_has_not_been_drawn(): void
    {
        Storage::fake('public');
        $raffle = Raffle::factory()->create();
        $photo = UploadedFile::fake()->image('tv.jpg')->store('prizes', 'public');
        $prize = Prize::factory()->for($raffle)->create(['photo_path' => $photo]);

        $response = $this->actingAs($raffle->user)->delete(route('raffles.prizes.destroy', [$raffle, $prize]));

        $response->assertRedirect(route('raffles.prizes.index', $raffle));
        $this->assertModelMissing($prize);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_a_prize_that_has_been_drawn_cannot_be_deleted(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($prize)->disqualified()->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.prizes.index', $raffle))
            ->delete(route('raffles.prizes.destroy', [$raffle, $prize]));

        $response->assertRedirect(route('raffles.prizes.index', $raffle));
        $response->assertSessionHas('error', 'This prize has already been drawn, so it can\'t be deleted.');
        $this->assertModelExists($prize);
    }

    public function test_other_users_cannot_add_prizes_to_a_raffle(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('raffles.prizes.store', $raffle), [
            'name' => 'Smart TV',
            'quantity' => '1',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('prizes', 0);
    }

    public function test_a_prize_cannot_be_reached_through_another_raffle(): void
    {
        $user = User::factory()->create();
        $ownRaffle = Raffle::factory()->for($user)->create();
        $otherPrize = Prize::factory()->create(['name' => 'Original']);

        $response = $this->actingAs($user)->put(route('raffles.prizes.update', [$ownRaffle, $otherPrize]), [
            'name' => 'Hijacked',
            'quantity' => '1',
        ]);

        $response->assertNotFound();
        $this->assertSame('Original', $otherPrize->refresh()->name);
    }
}
