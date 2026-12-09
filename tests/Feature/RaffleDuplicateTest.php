<?php

namespace Tests\Feature;

use App\Enums\RaffleStatus;
use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RaffleDuplicateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_copy_gets_the_details_logo_and_prizes_but_no_draws(): void
    {
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $photo = UploadedFile::fake()->image('tv.jpg')->store('prizes', 'public');
        $raffle = Raffle::factory()->create([
            'title' => 'Year-End Party',
            'venue' => 'Main Hall',
            'status' => RaffleStatus::Completed,
            'logo_path' => $logo,
        ]);
        $prize = Prize::factory()->for($raffle)->create(['name' => 'Smart TV', 'quantity' => 2, 'sort_order' => 1, 'photo_path' => $photo]);
        Draw::factory()->for($raffle)->for($prize)->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.duplicates.store', $raffle));

        $copy = Raffle::whereKeyNot($raffle->id)->sole();
        $response->assertRedirect(route('raffles.edit', $copy));

        $this->assertTrue($copy->user->is($raffle->user));
        $this->assertSame('Year-End Party (copy)', $copy->title);
        $this->assertSame('Main Hall', $copy->venue);
        $this->assertSame(RaffleStatus::Draft, $copy->status);
        $this->assertNotSame($logo, $copy->logo_path);
        Storage::disk('public')->assertExists($copy->logo_path);

        $prizeCopy = $copy->prizes()->sole();
        $this->assertSame('Smart TV', $prizeCopy->name);
        $this->assertSame(2, $prizeCopy->quantity);
        $this->assertNotSame($photo, $prizeCopy->photo_path);
        Storage::disk('public')->assertExists($prizeCopy->photo_path);

        $this->assertSame(0, $copy->draws()->count());
        $this->assertSame(0, $copy->entries()->count());
    }

    public function test_entries_are_copied_when_asked(): void
    {
        $raffle = Raffle::factory()->create();
        Entry::factory()->for($raffle)->create(['name' => 'Maria Santos', 'reference' => 'EMP-1']);
        Entry::factory()->for($raffle)->create(['name' => 'Juan Cruz']);

        $this->actingAs($raffle->user)->post(route('raffles.duplicates.store', $raffle), [
            'include_entries' => true,
        ]);

        $copy = Raffle::whereKeyNot($raffle->id)->sole();
        $this->assertSame(
            [['name' => 'Juan Cruz', 'reference' => null], ['name' => 'Maria Santos', 'reference' => 'EMP-1']],
            $copy->entries()->orderBy('name')->get(['name', 'reference'])->toArray(),
        );
        $this->assertSame(2, $raffle->entries()->count());
    }

    public function test_other_users_cannot_duplicate_a_raffle(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('raffles.duplicates.store', $raffle));

        $response->assertNotFound();
        $this->assertSame(1, Raffle::count());
    }
}
