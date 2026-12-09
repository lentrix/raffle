<?php

namespace App\Services;

use App\Models\Raffle;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importing entries from a CSV file in two steps: the uploaded file is kept
 * as a pending import and previewed, and its rows are only added when the
 * user confirms. The file is read again on confirm, so the duplicate check
 * reflects the entries at that moment.
 *
 * The file needs a header row with a "name" column; "reference" and
 * "description" columns are optional. Rows are skipped when they are
 * invalid or when their reference is already used in the raffle or earlier
 * in the file.
 */
class EntryCsvImport
{
    public const COLUMNS = ['name', 'reference', 'description'];

    public const MAX_ROWS = 10000;

    private const DISK = 'local';

    /**
     * Keep the uploaded file as the raffle's pending import, replacing any
     * earlier one, and return the import's id.
     */
    public function store(Raffle $raffle, UploadedFile $file): string
    {
        $this->disk()->deleteDirectory($this->directory($raffle));

        $id = (string) Str::uuid();
        $this->disk()->putFileAs($this->directory($raffle), $file, "{$id}.csv");

        return $id;
    }

    public function exists(Raffle $raffle, string $id): bool
    {
        return $this->disk()->exists($this->path($raffle, $id));
    }

    public function discard(Raffle $raffle, string $id): void
    {
        $this->disk()->delete($this->path($raffle, $id));
    }

    /**
     * Read and check every row of a pending import.
     *
     * @return array{
     *     error: ?string,
     *     total: int,
     *     valid: list<array{line: int, name: string, reference: ?string, description: ?string}>,
     *     duplicates: list<array{line: int, name: string, reference: string, reason: string}>,
     *     invalid: list<array{line: int, name: string, reference: ?string, errors: list<string>}>,
     * }
     */
    public function preview(Raffle $raffle, string $id): array
    {
        $result = ['error' => null, 'total' => 0, 'valid' => [], 'duplicates' => [], 'invalid' => []];

        $rows = $this->readRows($this->disk()->path($this->path($raffle, $id)));
        $header = array_shift($rows);

        $columns = $this->mapColumns($header['values'] ?? []);

        if ($columns === null) {
            $result['error'] = 'The first row must be a header row with a "name" column. Download the template to see the expected format.';

            return $result;
        }

        if (count($rows) > self::MAX_ROWS) {
            $result['error'] = 'The file has '.number_format(count($rows)).' rows. You can import up to '.number_format(self::MAX_ROWS).' rows at a time.';

            return $result;
        }

        // References are compared without regard to case, as MySQL does.
        $existingReferences = $raffle->entries()
            ->whereNotNull('reference')
            ->pluck('reference')
            ->mapWithKeys(fn (string $reference) => [mb_strtolower($reference) => true]);
        $referencesInFile = [];

        foreach ($rows as $row) {
            $result['total']++;
            $entry = $this->extract($row['values'], $columns);
            $errors = $this->validate($entry);

            if ($errors !== []) {
                $result['invalid'][] = ['line' => $row['line'], 'name' => $entry['name'], 'reference' => $entry['reference'], 'errors' => $errors];

                continue;
            }

            $key = $entry['reference'] !== null ? mb_strtolower($entry['reference']) : null;

            if ($key !== null && isset($existingReferences[$key])) {
                $result['duplicates'][] = [...$this->summary($row['line'], $entry), 'reason' => 'This reference is already in the raffle.'];

                continue;
            }

            if ($key !== null && isset($referencesInFile[$key])) {
                $result['duplicates'][] = [...$this->summary($row['line'], $entry), 'reason' => "Same reference as line {$referencesInFile[$key]}."];

                continue;
            }

            if ($key !== null) {
                $referencesInFile[$key] = $row['line'];
            }

            $result['valid'][] = ['line' => $row['line'], ...$entry];
        }

        return $result;
    }

    /**
     * Add the valid rows of a pending import to the raffle, then remove the
     * pending file.
     *
     * @return int The number of entries added.
     */
    public function import(Raffle $raffle, string $id): int
    {
        return DB::transaction(function () use ($raffle, $id) {
            // Lock the raffle so two confirmations can't both add the same rows.
            Raffle::whereKey($raffle->id)->lockForUpdate()->first();

            if (! $this->exists($raffle, $id)) {
                return 0;
            }

            $preview = $this->preview($raffle, $id);
            $added = $preview['error'] === null ? $raffle->addEntries($preview['valid']) : 0;

            $this->discard($raffle, $id);

            return $added;
        });
    }

    /**
     * The rows of a CSV file with their line numbers, skipping blank lines.
     * Accepts comma- or semicolon-separated files, in UTF-8 (with or without
     * a byte order mark) or Windows-1252 as saved by Excel.
     *
     * @return list<array{line: int, values: list<string>}>
     */
    private function readRows(string $path): array
    {
        $contents = (string) file_get_contents($path);
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($contents, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        $rows = [];
        $line = 0;

        while (($values = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $line++;

            if ($values === [null] || implode('', array_map('trim', $values)) === '') {
                continue;
            }

            $rows[] = ['line' => $line, 'values' => array_map(fn ($value) => (string) $value, $values)];
        }

        fclose($stream);

        return $rows;
    }

    /**
     * Column positions by name, or null when there is no "name" column.
     *
     * @param  list<string>  $header
     * @return array<string, int>|null
     */
    private function mapColumns(array $header): ?array
    {
        $positions = [];

        foreach ($header as $position => $title) {
            $title = Str::of($title)->trim()->lower()->toString();

            if (in_array($title, self::COLUMNS, true) && ! isset($positions[$title])) {
                $positions[$title] = $position;
            }
        }

        return isset($positions['name']) ? $positions : null;
    }

    /**
     * @param  list<string>  $values
     * @param  array<string, int>  $columns
     * @return array{name: string, reference: ?string, description: ?string}
     */
    private function extract(array $values, array $columns): array
    {
        $value = function (string $column) use ($values, $columns): ?string {
            $text = isset($columns[$column]) ? trim($values[$columns[$column]] ?? '') : '';

            return $text === '' ? null : $text;
        };

        return [
            'name' => $value('name') ?? '',
            'reference' => $value('reference'),
            'description' => $value('description'),
        ];
    }

    /**
     * @param  array{name: string, reference: ?string, description: ?string}  $entry
     * @return list<string>
     */
    private function validate(array $entry): array
    {
        $errors = [];

        if ($entry['name'] === '') {
            $errors[] = 'The name is missing.';
        } elseif (mb_strlen($entry['name']) > 255) {
            $errors[] = 'The name is longer than 255 characters.';
        }

        if ($entry['reference'] !== null && mb_strlen($entry['reference']) > 255) {
            $errors[] = 'The reference is longer than 255 characters.';
        }

        if ($entry['description'] !== null && mb_strlen($entry['description']) > 2000) {
            $errors[] = 'The description is longer than 2,000 characters.';
        }

        return $errors;
    }

    /**
     * @param  array{name: string, reference: ?string, description: ?string}  $entry
     * @return array{line: int, name: string, reference: string}
     */
    private function summary(int $line, array $entry): array
    {
        return ['line' => $line, 'name' => $entry['name'], 'reference' => (string) $entry['reference']];
    }

    private function directory(Raffle $raffle): string
    {
        return "entry-imports/{$raffle->id}";
    }

    private function path(Raffle $raffle, string $id): string
    {
        return $this->directory($raffle)."/{$id}.csv";
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }
}
