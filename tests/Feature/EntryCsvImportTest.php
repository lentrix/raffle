<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\Raffle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EntryCsvImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_the_template_lists_the_expected_columns(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->get(route('raffles.entry-imports.template', $raffle));

        $response->assertOk();
        $response->assertDownload('entries-template.csv');
        $this->assertStringStartsWith("name,reference,description\n", $response->streamedContent());
    }

    public function test_the_preview_sorts_rows_into_valid_duplicate_and_invalid(): void
    {
        $raffle = Raffle::factory()->create();
        Entry::factory()->for($raffle)->create(['reference' => 'EMP-0001']);

        $response = $this->upload($raffle, implode("\n", [
            'Name,Reference,Description',
            'Juan Dela Cruz,EMP-0002,Sales',
            'Maria Santos,emp-0001,',
            ',EMP-0003,No name',
            'Pedro Reyes,EMP-0002,Repeated reference',
            '',
            'Ana Lopez,,',
        ]));

        $response = $this->actingAs($raffle->user)->get($response->headers->get('Location'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Entries/ImportPreview')
            ->where('error', null)
            ->where('total', 5)
            ->where('validCount', 2)
            ->where('validSample.0', ['line' => 2, 'name' => 'Juan Dela Cruz', 'reference' => 'EMP-0002', 'description' => 'Sales'])
            ->where('validSample.1', ['line' => 7, 'name' => 'Ana Lopez', 'reference' => null, 'description' => null])
            ->where('duplicateCount', 2)
            ->where('duplicates.0', ['line' => 3, 'name' => 'Maria Santos', 'reference' => 'emp-0001', 'reason' => 'This reference is already in the raffle.'])
            ->where('duplicates.1', ['line' => 5, 'name' => 'Pedro Reyes', 'reference' => 'EMP-0002', 'reason' => 'Same reference as line 2.'])
            ->where('invalidCount', 1)
            ->where('invalid.0.line', 4)
            ->where('invalid.0.errors', ['The name is missing.'])
        );
        $this->assertDatabaseCount('entries', 1);
    }

    public function test_confirming_adds_only_the_valid_rows_and_removes_the_pending_file(): void
    {
        $raffle = Raffle::factory()->create();
        $location = $this->upload($raffle, "name,reference\nJuan Dela Cruz,EMP-0001\nMaria Santos,EMP-0001\n,EMP-0002\n")
            ->headers->get('Location');
        $importId = basename($location);

        $response = $this->actingAs($raffle->user)->post(route('raffles.entry-imports.confirm', [$raffle, $importId]));

        $response->assertRedirect(route('raffles.entries.index', $raffle));
        $response->assertSessionHas('success', '1 entry imported.');
        $this->assertSame(['Juan Dela Cruz'], $raffle->entries()->pluck('name')->all());
        Storage::disk('local')->assertMissing("entry-imports/{$raffle->id}/{$importId}.csv");
    }

    public function test_semicolon_separated_files_from_excel_are_read(): void
    {
        $raffle = Raffle::factory()->create();
        $location = $this->upload($raffle, "\xEF\xBB\xBFname;reference\nJuan Dela Cruz;EMP-0001\n")
            ->headers->get('Location');

        $response = $this->actingAs($raffle->user)->get($location);

        $response->assertInertia(fn (Assert $page) => $page
            ->where('validSample.0.name', 'Juan Dela Cruz')
            ->where('validSample.0.reference', 'EMP-0001')
        );
    }

    public function test_a_file_without_a_name_column_is_rejected_in_the_preview(): void
    {
        $raffle = Raffle::factory()->create();
        $location = $this->upload($raffle, "Juan Dela Cruz,EMP-0001\nMaria Santos,EMP-0002\n")
            ->headers->get('Location');

        $response = $this->actingAs($raffle->user)->get($location);

        $response->assertInertia(fn (Assert $page) => $page
            ->where('error', 'The first row must be a header row with a "name" column. Download the template to see the expected format.')
        );
    }

    public function test_the_upload_must_be_a_csv_file(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs($raffle->user)->post(route('raffles.entry-imports.store', $raffle), [
            'file' => UploadedFile::fake()->image('entries.png'),
        ]);

        $response->assertSessionHasErrors(['file' => 'The file must be a CSV file.']);
    }

    public function test_a_pending_import_cannot_be_used_through_another_raffle(): void
    {
        $raffle = Raffle::factory()->create();
        $importId = basename($this->upload($raffle, "name\nJuan Dela Cruz\n")->headers->get('Location'));
        $otherRaffle = Raffle::factory()->create();

        $response = $this->actingAs($otherRaffle->user)->post(route('raffles.entry-imports.confirm', [$otherRaffle, $importId]));

        $response->assertNotFound();
        $this->assertDatabaseCount('entries', 0);
    }

    public function test_other_users_cannot_import_into_a_raffle(): void
    {
        $raffle = Raffle::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('raffles.entry-imports.store', $raffle), [
            'file' => UploadedFile::fake()->createWithContent('entries.csv', "name\nJuan\n"),
        ]);

        $response->assertNotFound();
    }

    private function upload(Raffle $raffle, string $csv): TestResponse
    {
        return $this->actingAs($raffle->user)->post(route('raffles.entry-imports.store', $raffle), [
            'file' => UploadedFile::fake()->createWithContent('entries.csv', $csv),
        ]);
    }
}
