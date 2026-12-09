<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrizeRemainingSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_disqualified_draws_do_not_use_up_a_prize_slot(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 3]);
        Draw::factory()->for($raffle)->for($prize)->create();
        Draw::factory()->for($raffle)->for($prize)->disqualified()->create();

        $this->assertSame(2, $prize->remainingSlots());
        $this->assertSame(2, Prize::withCount('wonDraws')->find($prize->id)->remainingSlots());
    }

    public function test_a_prize_with_all_its_winners_has_no_remaining_slots(): void
    {
        $raffle = Raffle::factory()->create();
        $prize = Prize::factory()->for($raffle)->create(['quantity' => 1]);
        Draw::factory()->for($raffle)->for($prize)->create();

        $this->assertSame(0, $prize->remainingSlots());
    }
}
