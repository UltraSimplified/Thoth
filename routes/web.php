<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\DayController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\RestoreController;
use App\Http\Controllers\SeasonImageController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SpreadController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TodayController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [TodayController::class, 'show'])->name('today');

    Route::get('/days/{date}', [DayController::class, 'show'])
        ->name('days.show')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::get('/days/{date}/edit', [DayController::class, 'edit'])
        ->name('days.edit')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::put('/days/{date}', [DayController::class, 'update'])
        ->name('days.update')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::put('/days/{date}/evening', [DayController::class, 'updateEvening'])
        ->name('days.evening.update')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');

    Route::get('/calendar', [CalendarController::class, 'current'])->name('calendar');
    Route::get('/calendar/{year}/{month}', [CalendarController::class, 'show'])
        ->name('calendar.month')
        ->where(['year' => '[0-9]{4}', 'month' => '(1[0-2]|0?[1-9])']);

    Route::get('/cards', [CardController::class, 'index'])->name('cards');
    Route::get('/cards/{card}', [CardController::class, 'show'])->name('cards.show');
    Route::put('/cards/{card}/note', [CardController::class, 'updateNote'])->name('cards.note.update');
    Route::post('/cards/{card}/image', [CardController::class, 'updateImage'])->name('cards.image.update');
    Route::get('/cards/{card}/scan/{size}', [CardController::class, 'scan'])
        ->name('cards.scan')
        ->whereIn('size', ['full', 'thumb']);

    Route::get('/notes', [NoteController::class, 'index'])->name('notes');

    Route::get('/stats', [StatsController::class, 'show'])->name('stats');
    Route::get('/themes', [ThemeController::class, 'index'])->name('themes');
    Route::patch('/themes/{theme}', [ThemeController::class, 'update'])->name('themes.update');
    Route::post('/themes/{theme}/merge', [ThemeController::class, 'merge'])->name('themes.merge');
    Route::delete('/themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy');

    Route::get('/spreads', [SpreadController::class, 'index'])->name('spreads');
    Route::post('/spreads', [SpreadController::class, 'store'])->name('spreads.store');
    Route::get('/spreads/{spread}', [SpreadController::class, 'show'])->name('spreads.show');
    Route::put('/spreads/{spread}/positions/{position}', [SpreadController::class, 'place'])
        ->name('spreads.positions.update')
        ->whereNumber('position');
    Route::patch('/spreads/{spread}/positions/{position}/answer', [SpreadController::class, 'answer'])
        ->name('spreads.positions.answer')
        ->whereNumber('position');
    Route::patch('/spreads/{spread}/reflection', [SpreadController::class, 'reflect'])->name('spreads.reflection.update');
    Route::delete('/spreads/{spread}', [SpreadController::class, 'destroy'])->name('spreads.destroy');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/seasons/{definition}/{season}/image', [SeasonImageController::class, 'show'])->name('seasons.image');
    Route::post('/seasons/{definition}/{season}/image', [SeasonImageController::class, 'update'])->name('seasons.image.update');
    Route::delete('/seasons/{definition}/{season}/image', [SeasonImageController::class, 'destroy'])->name('seasons.image.destroy');

    Route::get('/export/backup.json', [ExportController::class, 'json'])->name('export.json');
    Route::get('/export/days.csv', [ExportController::class, 'days'])->name('export.days');
    Route::get('/export/card-notes.csv', [ExportController::class, 'cardNotes'])->name('export.card-notes');
    Route::post('/restore', [RestoreController::class, 'store'])->name('restore.store');
});

require __DIR__.'/auth.php';
