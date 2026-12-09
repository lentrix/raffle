<?php

namespace App\Http\Controllers;

use App\Models\Raffle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The winners list as CSV, as a print-friendly page and as PDF. Access to
 * the raffle is checked by the route group.
 */
class WinnerExportController extends Controller
{
    public function csv(Raffle $raffle): StreamedResponse
    {
        $prizes = $raffle->prizesWithWinners();

        return response()->streamDownload(function () use ($prizes) {
            $output = fopen('php://output', 'w');
            // Byte order mark, so Excel reads the file as UTF-8 (₱, ñ, etc.).
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['Prize no.', 'Prize', 'Value (PHP)', 'Donor', 'Winner', 'Reference', 'Description', 'Drawn at', 'Claimed at'], escape: '');

            foreach ($prizes as $number => $prize) {
                foreach ($prize->wonDraws as $draw) {
                    fputcsv($output, array_map($this->csvSafe(...), [
                        $number + 1,
                        $prize->name,
                        $prize->value,
                        $prize->donor,
                        $draw->entry->name,
                        $draw->entry->reference,
                        $draw->entry->description,
                        $this->localTime($draw->drawn_at),
                        $this->localTime($draw->claimed_at),
                    ]), escape: '');
                }
            }

            fclose($output);
        }, $this->filename($raffle, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Raffle $raffle): View
    {
        return view('exports.winners', [
            'raffle' => $raffle,
            'prizes' => $raffle->prizesWithWinners(),
            'forPdf' => false,
        ]);
    }

    public function pdf(Raffle $raffle): Response
    {
        return Pdf::loadView('exports.winners', [
            'raffle' => $raffle,
            'prizes' => $raffle->prizesWithWinners(),
            'forPdf' => true,
        ])->download($this->filename($raffle, 'pdf'));
    }

    private function filename(Raffle $raffle, string $extension): string
    {
        return Str::slug($raffle->title).'-winners.'.$extension;
    }

    private function localTime(?Carbon $time): string
    {
        return $time?->timezone(config('app.display_timezone'))->format('Y-m-d H:i') ?? '';
    }

    /**
     * Keep spreadsheet programs from running a cell as a formula (entry
     * names can come from uploaded files).
     */
    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
