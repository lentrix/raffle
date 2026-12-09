<?php

namespace Tests\Feature;

use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RaffleLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_a_raffle_can_be_created_with_a_logo(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('raffles.store'), [
            'title' => 'Year-End Party Raffle',
            'date' => '2026-12-20',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ]);

        $raffle = Raffle::sole();
        Storage::disk('public')->assertExists($raffle->logo_path);
    }

    public function test_replacing_the_logo_deletes_the_old_file(): void
    {
        $oldLogo = UploadedFile::fake()->image('old.png')->store('logos', 'public');
        $raffle = Raffle::factory()->create(['logo_path' => $oldLogo]);

        $this->actingAs($raffle->user)->put(route('raffles.update', $raffle), [
            ...$this->details($raffle),
            'logo' => UploadedFile::fake()->image('new.png'),
        ]);

        $raffle->refresh();
        $this->assertNotSame($oldLogo, $raffle->logo_path);
        Storage::disk('public')->assertExists($raffle->logo_path);
        Storage::disk('public')->assertMissing($oldLogo);
    }

    public function test_the_logo_can_be_removed(): void
    {
        $logo = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $raffle = Raffle::factory()->create(['logo_path' => $logo]);

        $this->actingAs($raffle->user)->put(route('raffles.update', $raffle), [
            ...$this->details($raffle),
            'remove_logo' => '1',
        ]);

        $this->assertNull($raffle->refresh()->logo_path);
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_updating_without_a_new_logo_keeps_the_current_one(): void
    {
        $logo = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $raffle = Raffle::factory()->create(['logo_path' => $logo]);

        $this->actingAs($raffle->user)->put(route('raffles.update', $raffle), $this->details($raffle));

        $this->assertSame($logo, $raffle->refresh()->logo_path);
        Storage::disk('public')->assertExists($logo);
    }

    public function test_deleting_a_raffle_deletes_its_logo_and_prize_photos(): void
    {
        $logo = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $photo = UploadedFile::fake()->image('tv.jpg')->store('prizes', 'public');
        $raffle = Raffle::factory()->create(['logo_path' => $logo]);
        Prize::factory()->for($raffle)->create(['photo_path' => $photo]);

        $this->actingAs($raffle->user)->delete(route('raffles.destroy', $raffle));

        Storage::disk('public')->assertMissing($logo);
        Storage::disk('public')->assertMissing($photo);
    }

    /**
     * @return array<string, string>
     */
    private function details(Raffle $raffle): array
    {
        return [
            'title' => $raffle->title,
            'date' => $raffle->date->toDateString(),
            'status' => $raffle->status->value,
        ];
    }
}
