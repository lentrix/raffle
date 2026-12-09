<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WinnerExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_csv_lists_active_winners_in_the_display_timezone(): void
    {
        config(['app.display_timezone' => 'Asia/Manila']);
        $raffle = Raffle::factory()->create(['title' => 'Year-End Party']);
        $prize = Prize::factory()->for($raffle)->create(['name' => 'Bicycle', 'value' => 9000, 'donor' => 'ACME']);
        $winner = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos', 'reference' => 'EMP-1']);
        $disqualified = Entry::factory()->for($raffle)->create(['name' => 'Pedro Reyes']);
        Draw::factory()->for($raffle)->for($prize)->for($winner)->create(['drawn_at' => '2026-12-20 12:30:00']);
        Draw::factory()->for($raffle)->for($prize)->for($disqualified)->disqualified()->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.winners.csv', $raffle));

        $response->assertDownload('year-end-party-winners.csv');
        $lines = explode("\n", trim(substr($response->streamedContent(), 3)));
        $this->assertSame([
            '"Prize no.",Prize,"Value (PHP)",Donor,Winner,Reference,Description,"Drawn at","Claimed at"',
            '1,Bicycle,9000.00,ACME,"Maria Santos",EMP-1,,"2026-12-20 20:30",',
        ], $lines);
    }

    public function test_csv_cells_that_look_like_formulas_are_neutralised(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create();
        $entry = Entry::factory()->for($raffle)->create(['name' => '=HYPERLINK("http://example.com")']);
        Draw::factory()->for($raffle)->for($prize)->for($entry)->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.winners.csv', $raffle));

        $this->assertStringContainsString('"\'=HYPERLINK(""http://example.com"")"', $response->streamedContent());
    }

    public function test_the_print_page_lists_the_winners(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['name' => 'Bicycle']);
        $entry = Entry::factory()->for($raffle)->create(['name' => 'Maria Santos']);
        Draw::factory()->for($raffle)->for($prize)->for($entry)->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.winners.print', $raffle));

        $response->assertOk();
        $response->assertSeeInOrder(['Bicycle', 'Maria Santos']);
    }

    public function test_the_winners_can_be_downloaded_as_pdf(): void
    {
        $raffle = Raffle::factory()->create(['title' => 'Year-End Party']);

        $response = $this->actingAs($raffle->user)->get(route('raffles.winners.pdf', $raffle));

        $response->assertDownload('year-end-party-winners.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_other_users_cannot_export_the_winners(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('raffles.winners.csv', $raffle));

        $response->assertNotFound();
    }
}
