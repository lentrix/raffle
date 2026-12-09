<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use App\Services\EntryCsvImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Importing entries from a CSV file: upload, preview, then confirm.
 * Access to the raffle is checked by the route group.
 */
class EntryImportController extends Controller
{
    public function __construct(private EntryCsvImport $csvImport) {}

    public function create(Raffle $raffle): Response
    {
        return Inertia::render('Entries/Import', [
            'raffle' => $raffle,
            'maxRows' => EntryCsvImport::MAX_ROWS,
        ]);
    }

    /**
     * A CSV file with the expected columns and an example row. The raffle
     * parameter is unused, but declaring it lets the route's access check
     * receive the raffle model.
     */
    public function template(Raffle $raffle): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, EntryCsvImport::COLUMNS, escape: '');
            fputcsv($output, ['Juan Dela Cruz', 'EMP-0001', 'Sales Department'], escape: '');
            fclose($output);
        }, 'entries-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, Raffle $raffle): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Choose a CSV file to import.',
            'file.mimes' => 'The file must be a CSV file.',
            'file.extensions' => 'The file must be a CSV file.',
            'file.max' => 'The file must not be larger than 5 MB.',
        ]);

        $id = $this->csvImport->store($raffle, $request->file('file'));

        return to_route('raffles.entry-imports.show', [$raffle, $id]);
    }

    public function show(Raffle $raffle, string $import): Response
    {
        abort_unless($this->csvImport->exists($raffle, $import), 404);

        $preview = $this->csvImport->preview($raffle, $import);

        return Inertia::render('Entries/ImportPreview', [
            'raffle' => $raffle,
            'importId' => $import,
            'error' => $preview['error'],
            'total' => $preview['total'],
            'validCount' => count($preview['valid']),
            // Only a sample of the rows to add; all skipped rows (up to a limit).
            'validSample' => array_slice($preview['valid'], 0, 10),
            'duplicates' => array_slice($preview['duplicates'], 0, 200),
            'duplicateCount' => count($preview['duplicates']),
            'invalid' => array_slice($preview['invalid'], 0, 200),
            'invalidCount' => count($preview['invalid']),
        ]);
    }

    public function confirm(Raffle $raffle, string $import): RedirectResponse
    {
        abort_unless($this->csvImport->exists($raffle, $import), 404);

        $added = $this->csvImport->import($raffle, $import);

        return to_route('raffles.entries.index', $raffle)
            ->with('success', number_format($added).' '.Str::plural('entry', $added).' imported.');
    }

    public function destroy(Raffle $raffle, string $import): RedirectResponse
    {
        $this->csvImport->discard($raffle, $import);

        return to_route('raffles.entries.index', $raffle)->with('success', 'Import cancelled.');
    }
}
