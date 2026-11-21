<?php

use App\Models\Card;
use App\Models\Day;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Date::setTestNow(CarbonImmutable::parse('2026-11-20 02:00', 'Europe/London'));
});

afterEach(fn () => Date::setTestNow());

it('writes tonight\'s backup as the JSON the settings page can restore', function () {
    $this->seed(DeckSeeder::class);

    $day = Day::factory()->onDate('2026-11-19')->create(['event_note' => 'Watch for reflections.']);
    $day->reading()->create(['card_id' => Card::where('slug', 'the-moon')->sole()->id]);

    $this->artisan('backup:nightly')->assertSuccessful();

    Storage::disk('local')->assertExists('backups/thoth-backup-2026-11-20.json');

    $backup = json_decode(Storage::disk('local')->get('backups/thoth-backup-2026-11-20.json'), true);

    expect($backup['days'])->toHaveCount(1)
        ->and($backup['days'][0]['date'])->toBe('2026-11-19')
        ->and($backup['days'][0]['reading']['card'])->toBe('the-moon');
});

it('keeps only the newest backups and leaves other files alone', function () {
    foreach (['2026-11-15', '2026-11-16', '2026-11-17', '2026-11-18', '2026-11-19'] as $date) {
        Storage::disk('local')->put("backups/thoth-backup-{$date}.json", '{}');
    }

    Storage::disk('local')->put('backups/notes.txt', 'keep me');

    $this->artisan('backup:nightly', ['--keep' => 3])->assertSuccessful();

    expect(Storage::disk('local')->allFiles('backups'))->toEqualCanonicalizing([
        'backups/notes.txt',
        'backups/thoth-backup-2026-11-18.json',
        'backups/thoth-backup-2026-11-19.json',
        'backups/thoth-backup-2026-11-20.json',
    ]);
});

it('runs every night at 02:00', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains($event->command, 'backup:nightly'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 2 * * *');
});
