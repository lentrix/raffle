<?php

namespace Tests\Feature;

use App\Models\Prize;
use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrizeOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_change_the_drawing_order(): void
    {
        $raffle = Raffle::factory()->create();
        $first = Prize::factory()->for($raffle)->create(['sort_order' => 1]);
        $second = Prize::factory()->for($raffle)->create(['sort_order' => 2]);
        $third = Prize::factory()->for($raffle)->create(['sort_order' => 3]);

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.prizes.index', $raffle))
            ->put(route('raffles.prize-order.update', $raffle), [
                'prizes' => [$third->id, $first->id, $second->id],
            ]);

        $response->assertRedirect(route('raffles.prizes.index', $raffle));
        $this->assertSame(1, $third->refresh()->sort_order);
        $this->assertSame(2, $first->refresh()->sort_order);
        $this->assertSame(3, $second->refresh()->sort_order);
    }

    public function test_the_new_order_must_list_exactly_the_raffles_prizes(): void
    {
        $raffle = Raffle::factory()->create();
        $first = Prize::factory()->for($raffle)->create(['sort_order' => 1]);
        $second = Prize::factory()->for($raffle)->create(['sort_order' => 2]);
        $otherRafflesPrize = Prize::factory()->create(['sort_order' => 7]);

        $response = $this->actingAs($raffle->user)->put(route('raffles.prize-order.update', $raffle), [
            'prizes' => [$second->id, $otherRafflesPrize->id],
        ]);

        $response->assertSessionHasErrors([
            'prizes' => 'The prize list has changed. Reload the page and try again.',
        ]);
        $this->assertSame(1, $first->refresh()->sort_order);
        $this->assertSame(2, $second->refresh()->sort_order);
        $this->assertSame(7, $otherRafflesPrize->refresh()->sort_order);
    }
}
