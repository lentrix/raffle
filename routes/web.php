<?php

use App\Http\Controllers\DrawClaimController;
use App\Http\Controllers\DrawController;
use App\Http\Controllers\DrawDisqualificationController;
use App\Http\Controllers\DrawHistoryController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\EntryImportController;
use App\Http\Controllers\EntryListController;
use App\Http\Controllers\EntryReinstatementController;
use App\Http\Controllers\PrizeController;
use App\Http\Controllers\PrizeOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RaffleController;
use App\Http\Controllers\RaffleDuplicateController;
use App\Http\Controllers\RaffleRoundController;
use App\Http\Controllers\WinnerController;
use App\Http\Controllers\WinnerExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/raffles');

    // Breeze's auth controllers redirect to "dashboard" after login and registration.
    Route::redirect('/dashboard', '/raffles')->name('dashboard');

    Route::resource('raffles', RaffleController::class);

    // Everything inside a raffle: only its owner gets in (others get a 404),
    // and nested records must belong to the raffle in the URL.
    Route::prefix('raffles/{raffle}')
        ->name('raffles.')
        ->middleware('can:update,raffle')
        ->scopeBindings()
        ->group(function () {
            Route::resource('prizes', PrizeController::class)->except('show');
            Route::put('prize-order', [PrizeOrderController::class, 'update'])->name('prize-order.update');

            Route::resource('entries', EntryController::class)->except(['create', 'show']);
            Route::post('entries/{entry}/reinstatement', [EntryReinstatementController::class, 'store'])->name('entries.reinstatement.store');
            Route::post('entry-list', [EntryListController::class, 'store'])->name('entry-list.store');

            Route::get('entry-imports/create', [EntryImportController::class, 'create'])->name('entry-imports.create');
            Route::get('entry-imports/template', [EntryImportController::class, 'template'])->name('entry-imports.template');
            Route::post('entry-imports', [EntryImportController::class, 'store'])->name('entry-imports.store');
            Route::get('entry-imports/{import}', [EntryImportController::class, 'show'])->whereUuid('import')->name('entry-imports.show');
            Route::post('entry-imports/{import}/confirm', [EntryImportController::class, 'confirm'])->whereUuid('import')->name('entry-imports.confirm');
            Route::delete('entry-imports/{import}', [EntryImportController::class, 'destroy'])->whereUuid('import')->name('entry-imports.destroy');

            Route::get('draw', [DrawController::class, 'index'])->name('draws.index');
            Route::post('draws', [DrawController::class, 'store'])->name('draws.store');
            Route::delete('draws/{draw}', [DrawController::class, 'destroy'])->name('draws.destroy');
            Route::post('draws/{draw}/disqualification', [DrawDisqualificationController::class, 'store'])->name('draws.disqualification.store');
            Route::post('draws/{draw}/claim', [DrawClaimController::class, 'store'])->name('draws.claim.store');
            Route::delete('draws/{draw}/claim', [DrawClaimController::class, 'destroy'])->name('draws.claim.destroy');
            Route::post('rounds', [RaffleRoundController::class, 'store'])->name('rounds.store');
            Route::get('draw-history', [DrawHistoryController::class, 'index'])->name('draw-history.index');

            Route::get('winners', [WinnerController::class, 'index'])->name('winners.index');
            Route::get('winners/export.csv', [WinnerExportController::class, 'csv'])->name('winners.csv');
            Route::get('winners/print', [WinnerExportController::class, 'print'])->name('winners.print');
            Route::get('winners/export.pdf', [WinnerExportController::class, 'pdf'])->name('winners.pdf');

            Route::post('duplicates', [RaffleDuplicateController::class, 'store'])->name('duplicates.store');
        });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
