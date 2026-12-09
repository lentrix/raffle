<?php

use App\Http\Controllers\DrawController;
use App\Http\Controllers\DrawDisqualificationController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\EntryImportController;
use App\Http\Controllers\EntryListController;
use App\Http\Controllers\PrizeController;
use App\Http\Controllers\PrizeOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RaffleController;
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
            Route::post('entry-list', [EntryListController::class, 'store'])->name('entry-list.store');

            Route::get('entry-imports/create', [EntryImportController::class, 'create'])->name('entry-imports.create');
            Route::get('entry-imports/template', [EntryImportController::class, 'template'])->name('entry-imports.template');
            Route::post('entry-imports', [EntryImportController::class, 'store'])->name('entry-imports.store');
            Route::get('entry-imports/{import}', [EntryImportController::class, 'show'])->whereUuid('import')->name('entry-imports.show');
            Route::post('entry-imports/{import}/confirm', [EntryImportController::class, 'confirm'])->whereUuid('import')->name('entry-imports.confirm');
            Route::delete('entry-imports/{import}', [EntryImportController::class, 'destroy'])->whereUuid('import')->name('entry-imports.destroy');

            Route::get('draw', [DrawController::class, 'index'])->name('draws.index');
            Route::post('draws', [DrawController::class, 'store'])->name('draws.store');
            Route::post('draws/{draw}/disqualification', [DrawDisqualificationController::class, 'store'])->name('draws.disqualification.store');
        });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
