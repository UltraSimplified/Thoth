<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\Scopes\MemberScope;
use App\Models\Setting;
use App\Models\Theme;
use App\Models\User;
use App\Services\AppSettings;
use App\Services\BackupExporter;
use App\Services\MemberDeck;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\SplFileInfo;

/*
 * These tests roll the three multi-member migrations back, with every migration after them, build data in the
 * single-user shape and migrate again. The deck is seeded first, so the seeder always writes the current schema.
 * They leave RefreshDatabase's transaction first: SQLite rebuilds a table to change it, with foreign keys switched
 * off, and that switch is ignored inside a transaction. Run inside one, dropping the old days table would cascade
 * and delete its readings. The real upgrade runs no wrapping transaction. Leaving it here makes the next test
 * start from a fresh migrate.
 */
beforeEach(function () {
    DB::rollBack();
    Storage::fake('public');
    Storage::fake('scans');
    $this->seed(DeckSeeder::class);
    Artisan::call('migrate:rollback', ['--step' => migrationsSinceMembers(), '--force' => true]);
});

/**
 * How many migrations to roll back to reach the single-user schema: the three multi-member migrations and every
 * migration after them.
 */
function migrationsSinceMembers(): int
{
    return collect(File::files(database_path('migrations')))
        ->filter(fn (SplFileInfo $file): bool => $file->getFilename() >= '2026_11_21_165430_add_member_columns.php')
        ->count();
}

/**
 * The single-user install: one account, a day with a reading, a jumper, a clarifier and a theme, a note-only
 * day, settings, a card note and a scan of The Aeon on the public disk.
 */
function singleUserInstall(): int
{
    $ownerId = DB::table('users')->insertGetId([
        'name' => 'Owner', 'email' => 'owner@example.com', 'password' => bcrypt('password'),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $card = fn (string $slug): int => (int) DB::table('cards')->where('slug', $slug)->value('id');

    $dayId = DB::table('days')->insertGetId([
        'date' => '2026-02-05', 'event_note' => 'Post late', 'outcome_note' => 'It came at noon',
        'resonated' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('days')->insert([
        'date' => '2026-02-06', 'event_note' => 'A note-only day', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $readingId = DB::table('readings')->insertGetId([
        'day_id' => $dayId, 'card_id' => $card('the-tower'), 'question' => 'What breaks?',
        'interpretation_notes' => 'Air unchallenged', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('reading_cards')->insert([
        ['reading_id' => $readingId, 'card_id' => $card('the-moon'), 'kind' => 'jumper', 'position' => 1, 'created_at' => now(), 'updated_at' => now()],
        ['reading_id' => $readingId, 'card_id' => $card('the-sun'), 'kind' => 'clarifier', 'position' => 1, 'created_at' => now(), 'updated_at' => now()],
    ]);
    $themeId = DB::table('themes')->insertGetId(['name' => 'Money', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('day_theme')->insert(['day_id' => $dayId, 'theme_id' => $themeId]);
    DB::table('settings')->insert([
        ['key' => 'birth_date', 'value' => '1970-10-28', 'created_at' => now(), 'updated_at' => now()],
        ['key' => 'season_definition', 'value' => 'celtic', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('cards')->where('slug', 'the-aeon')->update(['personal_note' => 'Renewal', 'image_version' => 2]);
    DB::table('cards')->where('slug', 'the-star')->update(['personal_note' => 'Hope']);
    Storage::disk('public')->put('cards/the-aeon.webp', 'aeon scan');
    Storage::disk('public')->put('cards/thumbs/the-aeon.webp', 'aeon thumbnail');

    return $ownerId;
}

it('gives the one account every existing record and makes it the administrator', function () {
    $ownerId = singleUserInstall();

    Artisan::call('migrate', ['--force' => true]);

    expect(User::find($ownerId)->is_admin)->toBeTrue();

    foreach (['days', 'readings', 'reading_cards', 'themes', 'settings', 'user_cards'] as $table) {
        expect(DB::table($table)->count())->toBeGreaterThan(0)
            ->and(DB::table($table)->where('user_id', '!=', $ownerId)->orWhereNull('user_id')->count())->toBe(0);
    }

    expect(DB::table('days')->count())->toBe(2)
        ->and(DB::table('readings')->count())->toBe(1)
        ->and(DB::table('reading_cards')->count())->toBe(2);
});

it('encrypts the free text in place and the app reads it back unchanged', function () {
    $ownerId = singleUserInstall();

    Artisan::call('migrate', ['--force' => true]);

    $stored = DB::table('days')->where('date', '2026-02-05')->first();
    $reading = DB::table('readings')->first();
    $theme = DB::table('themes')->first();
    $birthDate = DB::table('settings')->where('key', 'birth_date')->value('value');

    expect($stored->event_note)->not->toBe('Post late')
        ->and(Crypt::decryptString($stored->event_note))->toBe('Post late')
        ->and(Crypt::decryptString($stored->outcome_note))->toBe('It came at noon')
        ->and(Crypt::decryptString($reading->question))->toBe('What breaks?')
        ->and(Crypt::decryptString($reading->interpretation_notes))->toBe('Air unchallenged')
        ->and(Crypt::decryptString($theme->name))->toBe('Money')
        ->and($theme->name_hash)->toBe(Theme::nameHash($ownerId, 'Money'))
        ->and(Crypt::decryptString($birthDate))->toBe('1970-10-28');

    $this->actingAs(User::find($ownerId));

    expect(Day::where('date', '2026-02-05')->sole()->reading->interpretation_notes)->toBe('Air unchallenged')
        ->and(Theme::findOrCreateByName('money')->id)->toBe($theme->id)
        ->and(app(AppSettings::class)->birthDate()->toDateString())->toBe('1970-10-28')
        ->and(app(AppSettings::class)->seasonDefinition()->value)->toBe('celtic');
});

it('moves the scans into the owner\'s private folder and keeps showing them', function () {
    $ownerId = singleUserInstall();

    Artisan::call('migrate', ['--force' => true]);

    Storage::disk('public')->assertMissing('cards/the-aeon.webp');
    Storage::disk('public')->assertMissing('cards/thumbs/the-aeon.webp');
    expect(Storage::disk('scans')->get("{$ownerId}/the-aeon.webp"))->toBe('aeon scan')
        ->and(Storage::disk('scans')->get("{$ownerId}/thumbs/the-aeon.webp"))->toBe('aeon thumbnail');

    $this->actingAs(User::find($ownerId));
    $aeon = Card::where('slug', 'the-aeon')->sole();
    $star = Card::where('slug', 'the-star')->sole();

    expect(app(MemberDeck::class)->scanToken($aeon))->not->toBeNull()
        ->and(app(MemberDeck::class)->scanToken($star))->toBeNull()
        ->and($star->imageUrl())->toBe(asset('images/card-back.svg'));

    $this->get($aeon->imageUrl())->assertOk();
    expect(Schema::hasColumn('cards', 'personal_note'))->toBeFalse()
        ->and(Schema::hasColumn('cards', 'image_version'))->toBeFalse();
});

it('exports the same content after the upgrade as the single-user install held', function () {
    $ownerId = singleUserInstall();

    Artisan::call('migrate', ['--force' => true]);
    $this->actingAs(User::find($ownerId));
    $export = app(BackupExporter::class)->toArray();

    expect($export['days'])->toBe([
        [
            'date' => '2026-02-05',
            'event_note' => 'Post late',
            'outcome_note' => 'It came at noon',
            'resonated' => true,
            'themes' => ['Money'],
            'reading' => [
                'card' => 'the-tower',
                'question' => 'What breaks?',
                'interpretation_notes' => 'Air unchallenged',
                'jumpers' => ['the-moon'],
                'clarifiers' => ['the-sun'],
            ],
        ],
        [
            'date' => '2026-02-06',
            'event_note' => 'A note-only day',
            'outcome_note' => null,
            'resonated' => null,
            'themes' => [],
            'reading' => null,
        ],
    ])->and($export['card_notes'])->toBe([
        ['card' => 'the-aeon', 'note' => 'Renewal'],
        ['card' => 'the-star', 'note' => 'Hope'],
    ]);
});

it('stops without changing anything when there is data but more than one account', function () {
    singleUserInstall();
    DB::table('users')->insert([
        'name' => 'Second', 'email' => 'second@example.com', 'password' => bcrypt('password'),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => Artisan::call('migrate', ['--force' => true]))
        ->toThrow(RuntimeException::class, 'and 2 accounts');

    expect(Schema::hasColumn('users', 'is_admin'))->toBeFalse()
        ->and(Schema::hasColumn('days', 'user_id'))->toBeFalse()
        ->and(DB::table('days')->where('date', '2026-02-05')->value('event_note'))->toBe('Post late');
    Storage::disk('public')->assertExists('cards/the-aeon.webp');
});

it('stops without changing anything when there is data but no account', function () {
    singleUserInstall();
    DB::table('users')->delete();

    expect(fn () => Artisan::call('migrate', ['--force' => true]))
        ->toThrow(RuntimeException::class, 'and 0 accounts');

    expect(Schema::hasColumn('days', 'user_id'))->toBeFalse()
        ->and(DB::table('days')->count())->toBe(2);
});

it('upgrades an empty install without an account', function () {
    Artisan::call('migrate', ['--force' => true]);

    expect(Schema::hasTable('user_cards'))->toBeTrue()
        ->and(Day::query()->withoutGlobalScope(MemberScope::class)->count())->toBe(0)
        ->and(Setting::query()->withoutGlobalScope(MemberScope::class)->count())->toBe(0);
});
