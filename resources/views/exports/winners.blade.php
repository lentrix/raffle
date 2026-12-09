{{-- Winners list for printing and PDF. $forPdf hides the print controls. --}}
@php
    $timezone = config('app.display_timezone');
    $peso = fn ($value) => $value === null ? null : '₱'.number_format((float) $value, 2);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>Winners · {{ $raffle->title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; color: #111827; font-size: 12px; margin: 24px; }
        h1 { color: #1338be; font-size: 22px; margin: 0; }
        .meta { color: #4b5563; margin: 4px 0 20px; }
        .prize { margin-bottom: 16px; page-break-inside: avoid; }
        .prize h2 { font-size: 14px; margin: 0 0 6px; padding: 6px 8px; background: #eef3ff; border-left: 4px solid #1338be; }
        .prize h2 small { font-weight: normal; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 4px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        th { color: #4b5563; font-weight: 600; font-size: 11px; }
        .muted { color: #6b7280; }
        .controls { margin-bottom: 20px; }
        .controls button { background: #1338be; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; font-size: 14px; cursor: pointer; }
        .footer { margin-top: 24px; color: #6b7280; font-size: 10px; }
        @media print { .controls { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    @unless ($forPdf)
        <div class="controls">
            <button type="button" onclick="window.print()">Print</button>
        </div>
    @endunless

    <h1>{{ $raffle->title }} · Winners</h1>
    <p class="meta">
        {{ $raffle->date->format('F j, Y') }}@if ($raffle->venue) · {{ $raffle->venue }}@endif
    </p>

    @forelse ($prizes as $number => $prize)
        <div class="prize">
            <h2>
                {{ $number + 1 }}. {{ $prize->name }}
                <small>
                    @if ($prize->value !== null) · {{ $peso($prize->value) }}@endif
                    @if ($prize->donor) · Donated by {{ $prize->donor }}@endif
                    · {{ $prize->won_draws_count }} of {{ $prize->quantity }} drawn
                </small>
            </h2>

            @if ($prize->wonDraws->isEmpty())
                <p class="muted">Not drawn yet.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th style="width: 34%">Winner</th>
                            <th style="width: 18%">Reference</th>
                            <th style="width: 24%">Description</th>
                            <th style="width: 12%">Drawn</th>
                            <th style="width: 12%">Claimed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($prize->wonDraws as $draw)
                            <tr>
                                <td>{{ $draw->entry->name }}</td>
                                <td>{{ $draw->entry->reference }}</td>
                                <td>{{ $draw->entry->description }}</td>
                                <td>{{ $draw->drawn_at->timezone($timezone)->format('M j, g:i A') }}</td>
                                <td>{{ $draw->claimed_at?->timezone($timezone)->format('M j, g:i A') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @empty
        <p class="muted">This raffle has no prizes.</p>
    @endforelse

    <p class="footer">Generated {{ now()->timezone($timezone)->format('F j, Y g:i A') }}</p>
</body>
</html>
