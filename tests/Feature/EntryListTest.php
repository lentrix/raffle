<?php

namespace Tests\Feature;

use App\Models\Raffle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntryListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pasted_list_adds_one_entry_per_non_blank_line(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)
            ->from(route('raffles.entries.index', $raffle))
            ->post(route('raffles.entry-list.store', $raffle), [
                'names' => "Juan Dela Cruz\r\n\r\n  Maria Santos  \nJuan Dela Cruz\n",
            ]);

        $response->assertRedirect(route('raffles.entries.index', $raffle));
        $response->assertSessionHas('success', '3 entries added.');
        $this->assertSame(
            ['Juan Dela Cruz', 'Juan Dela Cruz', 'Maria Santos'],
            $raffle->entries()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_a_pasted_list_rejects_names_longer_than_255_characters(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.entry-list.store', $raffle), [
            'names' => "Juan Dela Cruz\n".str_repeat('a', 256),
        ]);

        $response->assertSessionHasErrors('names');
        $this->assertDatabaseCount('entries', 0);
    }

    public function test_a_pasted_list_needs_at_least_one_name(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.entry-list.store', $raffle), [
            'names' => "\n   \n",
        ]);

        $response->assertSessionHasErrors(['names' => 'Enter at least one name.']);
        $this->assertDatabaseCount('entries', 0);
    }
}
