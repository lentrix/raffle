<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adding entries by pasting a list of names, one per line.
 */
class EntryListController extends Controller
{
    private const MAX_NAMES = 5000;

    public function store(Request $request, Raffle $raffle): RedirectResponse
    {
        $validated = $request->validate([
            'names' => ['required', 'string', 'max:1000000'],
        ], [
            'names.required' => 'Enter at least one name.',
        ]);

        $names = Str::of($validated['names'])
            ->explode("\n")
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => $line !== '')
            ->values();

        if ($names->isEmpty()) {
            throw ValidationException::withMessages(['names' => 'Enter at least one name.']);
        }

        if ($names->count() > self::MAX_NAMES) {
            throw ValidationException::withMessages([
                'names' => 'You can add up to '.number_format(self::MAX_NAMES).' names at a time. Use a CSV import for more.',
            ]);
        }

        $tooLong = $names->first(fn (string $name) => mb_strlen($name) > 255);

        if ($tooLong !== null) {
            throw ValidationException::withMessages([
                'names' => 'This name is longer than 255 characters: "'.Str::limit($tooLong, 40).'"',
            ]);
        }

        $added = $raffle->addEntries($names->map(fn (string $name) => ['name' => $name]));

        return back()->with('success', number_format($added).' '.Str::plural('entry', $added).' added.');
    }
}
