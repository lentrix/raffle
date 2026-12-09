<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Entry;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntryWinningScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_entries_are_split_into_winning_and_non_winning_by_active_wins(): void
    {
        $raffle = Raffle::factory()->create();
        $winner = Entry::factory()->for($raffle)->create();
        $disqualifiedOnly = Entry::factory()->for($raffle)->create();
        $winnerAfterDisqualification = Entry::factory()->for($raffle)->create();
        $neverDrawn = Entry::factory()->for($raffle)->create();
        Draw::factory()->for($raffle)->for($winner)->create();
        Draw::factory()->for($raffle)->for($disqualifiedOnly)->disqualified()->create();
        Draw::factory()->for($raffle)->for($winnerAfterDisqualification)->disqualified()->create();
        Draw::factory()->for($raffle)->for($winnerAfterDisqualification)->create();

        $winning = Entry::winning()->orderBy('id')->pluck('id')->all();
        $nonWinning = Entry::nonWinning()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$winner->id, $winnerAfterDisqualification->id], $winning);
        $this->assertSame([$disqualifiedOnly->id, $neverDrawn->id], $nonWinning);
    }
}
