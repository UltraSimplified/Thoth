<?php

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Day;
use App\Models\ReadingCard;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Models\Theme;
use App\Models\User;
use App\Models\UserCard;
use App\Services\MemberDeck;
use App\Services\SpreadWriter;
use Database\Seeders\DeckSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

/**
 * A day with a reading, a jumper, a theme and a card note, to export and restore.
 */
function recordedDay(): Day
{
    $day = Day::factory()->onDate('2026-02-05')->create([
        'event_note' => 'Post late',
        'resonated' => true,
    ]);

    $reading = $day->reading()->create([
        'card_id' => Card::where('slug', 'the-tower')->sole()->id,
        'question' => 'What breaks?',
        'interpretation_notes' => 'Air unchallenged',
    ]);

    ReadingCard::create([
        'reading_id' => $reading->id,
        'card_id' => Card::where('slug', 'the-moon')->sole()->id,
        'kind' => 'jumper',
        'position' => 1,
    ]);

    $day->themes()->attach(Theme::create(['name' => 'Work']));

    app(MemberDeck::class)->saveNote(Card::where('slug', 'the-aeon')->sole(), 'Renewal');

    return $day;
}

/**
 * The cards of the backed-up spread, by position.
 */
const BACKED_UP_SPREAD_CARDS = [
    1 => 'the-sun',
    2 => 'five-of-swords',
    3 => 'the-star',
    4 => 'ten-of-disks',
    5 => 'three-of-cups',
    6 => 'seven-of-wands',
    7 => 'queen-of-cups',
    8 => 'two-of-disks',
    9 => 'the-moon',
    10 => 'ace-of-cups',
];

/**
 * A finished Celtic Cross on a summer morning, laid on the Tower, with two answers and a paragraph.
 */
function recordedSpread(): Spread
{
    $spread = Spread::create([
        'date' => '2026-06-05',
        'started_at' => '2026-06-05 08:30:00',
        'significator_card_id' => Card::where('slug', 'the-tower')->sole()->id,
        'question' => 'What shifts at work?',
    ]);
    $writer = app(SpreadWriter::class);

    foreach (BACKED_UP_SPREAD_CARDS as $position => $slug) {
        $writer->place($spread, CelticCrossPosition::from($position), Card::where('slug', $slug)->sole());
    }

    $writer->answer($spread, CelticCrossPosition::Heart, true);
    $writer->answer($spread, CelticCrossPosition::Crossing, false);
    $writer->reflect($spread, 'The crossing card was the meeting.');

    return $spread->refresh();
}

/**
 * Restore a backup's JSON text as the signed-in member.
 */
function restoreBackup(string $json): TestResponse
{
    return test()->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $json)]);
}

it('exports days, readings, jumpers, clarifiers, themes and card notes as JSON', function () {
    recordedDay();

    $json = $this->actingAs($this->user)
        ->get(route('export.json'))
        ->assertOk()
        ->assertHeader('Content-Disposition')
        ->json();

    expect($json['version'])->toBe(2)
        ->and($json['days'])->toHaveCount(1)
        ->and($json['days'][0])->toMatchArray([
            'date' => '2026-02-05',
            'event_note' => 'Post late',
            'resonated' => true,
            'themes' => ['Work'],
            'reading' => [
                'card' => 'the-tower',
                'question' => 'What breaks?',
                'interpretation_notes' => 'Air unchallenged',
                'jumpers' => ['the-moon'],
                'clarifiers' => [],
            ],
        ])
        ->and($json['card_notes'])->toBe([['card' => 'the-aeon', 'note' => 'Renewal']])
        ->and($json['spreads'])->toBe([]);
});

it('exports each spread with its cards, answers and paragraph, and leaves the interpretation out', function () {
    recordedSpread();

    $json = $this->get(route('export.json'))->assertOk()->json();

    expect($json['spreads'])->toBe([[
        'date' => '2026-06-05',
        'started_at' => '2026-06-05T08:30:00+01:00',
        'significator' => 'the-tower',
        'question' => 'What shifts at work?',
        'reflection' => 'The crossing card was the meeting.',
        'cards' => array_map(fn (int $position, string $slug): array => [
            'position' => $position,
            'card' => $slug,
            'rings_true' => match ($position) {
                1 => true,
                2 => false,
                default => null,
            },
        ], array_keys(BACKED_UP_SPREAD_CARDS), BACKED_UP_SPREAD_CARDS),
    ]]);
});

it('exports days as CSV with one row per day', function () {
    recordedDay();

    $csv = $this->actingAs($this->user)->get(route('export.days'))->assertOk()->getContent();

    $rows = array_map('str_getcsv', explode("\n", trim($csv)));

    expect($rows[0])->toBe(['date', 'event_note', 'outcome_note', 'resonated', 'card', 'question', 'interpretation_notes', 'jumpers', 'clarifiers', 'themes'])
        ->and($rows)->toHaveCount(2)
        ->and($rows[1])->toBe(['2026-02-05', 'Post late', '', 'yes', 'the-tower', 'What breaks?', 'Air unchallenged', 'the-moon', '', 'Work']);
});

it('exports card notes as CSV', function () {
    recordedDay();

    $csv = $this->actingAs($this->user)->get(route('export.card-notes'))->assertOk()->getContent();

    expect(array_map('str_getcsv', explode("\n", trim($csv))))->toBe([
        ['card', 'name', 'note'],
        ['the-aeon', 'The Aeon', 'Renewal'],
    ]);
});

it('restores a backup this app exported, bringing back the same days and notes', function () {
    recordedDay();
    $backup = $this->actingAs($this->user)->get(route('export.json'))->getContent();

    Day::query()->delete();
    UserCard::query()->get()->each->delete();

    $this->actingAs($this->user)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $backup)])
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'Restored 1 days and 1 card notes.');

    $day = Day::where('date', '2026-02-05')->sole();

    expect($day->event_note)->toBe('Post late')
        ->and($day->resonated)->toBeTrue()
        ->and($day->themes->pluck('name')->all())->toBe(['Work'])
        ->and($day->reading->card->slug)->toBe('the-tower')
        ->and($day->reading->jumpers->map(fn ($entry) => $entry->card->slug)->all())->toBe(['the-moon'])
        ->and(app(MemberDeck::class)->note(Card::where('slug', 'the-aeon')->sole()))->toBe('Renewal');
});

it('restores over an existing day with the same date', function () {
    recordedDay();
    $backup = $this->actingAs($this->user)->get(route('export.json'))->getContent();

    Day::where('date', '2026-02-05')->sole()->update(['event_note' => 'Changed since']);

    $this->actingAs($this->user)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $backup)])
        ->assertRedirect();

    expect(Day::where('date', '2026-02-05')->count())->toBe(1)
        ->and(Day::where('date', '2026-02-05')->sole()->event_note)->toBe('Post late');
});

it('restores a spread with its cards, answers and paragraph, and rebuilds its interpretation', function () {
    $original = recordedSpread();
    $backup = $this->get(route('export.json'))->getContent();
    app(SpreadWriter::class)->delete($original);

    restoreBackup($backup)
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'Restored 0 days, 0 card notes and 1 spreads.');

    $restored = Spread::query()->with(['significator', 'cards.card'])->sole();

    expect($restored->date->toDateString())->toBe('2026-06-05')
        ->and($restored->started_at->toIso8601String())->toBe('2026-06-05T08:30:00+01:00')
        ->and($restored->significator->slug)->toBe('the-tower')
        ->and($restored->question)->toBe('What shifts at work?')
        ->and($restored->reflection)->toBe('The crossing card was the meeting.')
        ->and($restored->isComplete())->toBeTrue()
        ->and($restored->cards->mapWithKeys(fn (SpreadCard $placed): array => [$placed->position->value => $placed->card->slug])->all())
        ->toBe(BACKED_UP_SPREAD_CARDS)
        ->and($restored->cards->pluck('rings_true')->all())->toBe([true, false, null, null, null, null, null, null, null, null])
        ->and($restored->interpretation)->not->toBeNull()->toBe($original->interpretation);
});

it('restores a spread laid without a starting card, finished when it was started, and exports it again', function () {
    $backup = json_encode([
        'version' => 2,
        'days' => [],
        'spreads' => [[
            'date' => '2026-01-11',
            'started_at' => '2026-01-11T23:00:00+00:00',
            'significator' => null,
            'question' => 'How will my life change?',
            'cards' => array_map(
                fn (int $position, string $slug): array => ['position' => $position, 'card' => $slug],
                array_keys(BACKED_UP_SPREAD_CARDS),
                BACKED_UP_SPREAD_CARDS,
            ),
        ]],
    ]);

    restoreBackup($backup)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'Restored 0 days, 0 card notes and 1 spreads.');

    $restored = Spread::query()->sole();

    expect($restored->significator_card_id)->toBeNull()
        ->and($restored->date->toDateString())->toBe('2026-01-11')
        ->and($restored->completed_at->toIso8601String())->toBe('2026-01-11T23:00:00+00:00')
        ->and($restored->interpretation['lines'])->toHaveCount(10)
        ->and($restored->interpretation['summary']['opening'])->toBeNull()
        ->and($this->get(route('export.json'))->json('spreads.0.significator'))->toBeNull();
});

it('restores over a spread started at the same time, so restoring twice leaves one copy', function () {
    $spread = recordedSpread();
    $backup = $this->get(route('export.json'))->getContent();
    app(SpreadWriter::class)->reflect($spread, 'Changed since');

    restoreBackup($backup)->assertRedirect(route('settings'));
    restoreBackup($backup)->assertRedirect(route('settings'));

    expect(Spread::count())->toBe(1)
        ->and(SpreadCard::count())->toBe(10)
        ->and(Spread::sole()->reflection)->toBe('The crossing card was the meeting.');
});

it('restores a backup from before spreads, leaving the member\'s spreads as they are', function () {
    $spread = recordedSpread();
    $backup = json_encode([
        'version' => 1,
        'days' => [[
            'date' => '2026-02-05',
            'event_note' => 'Post late',
            'reading' => ['card' => 'the-sun', 'jumpers' => [], 'clarifiers' => []],
            'themes' => [],
        ]],
        'card_notes' => [['card' => 'the-aeon', 'note' => 'Renewal']],
    ]);

    restoreBackup($backup)
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'Restored 1 days and 1 card notes.');

    expect(Day::where('date', '2026-02-05')->sole()->reading->card->slug)->toBe('the-sun')
        ->and(Spread::sole()->id)->toBe($spread->id)
        ->and(Spread::sole()->reflection)->toBe('The crossing card was the meeting.')
        ->and(Spread::sole()->interpretation)->toBe($spread->interpretation)
        ->and(SpreadCard::count())->toBe(10);
});

it('refuses a spread with cards it cannot hold, and writes nothing', function (array $cards, array $errors) {
    $backup = json_encode([
        'version' => 2,
        'days' => [[
            'date' => '2026-02-05',
            'event_note' => 'Post late',
            'reading' => null,
            'themes' => [],
        ]],
        'card_notes' => [],
        'spreads' => [[
            'date' => '2026-06-05',
            'started_at' => '2026-06-05T08:30:00+01:00',
            'significator' => 'the-tower',
            'question' => null,
            'reflection' => null,
            'cards' => $cards,
        ]],
    ]);

    restoreBackup($backup)->assertSessionHasErrors($errors);

    expect(Spread::count())->toBe(0)
        ->and(Day::count())->toBe(0);
})->with([
    'the same card twice' => [
        [['position' => 1, 'card' => 'the-sun', 'rings_true' => null], ['position' => 2, 'card' => 'the-sun', 'rings_true' => null]],
        ['spreads.0' => 'A spread in this backup holds the same card twice.'],
    ],
    'the same position twice' => [
        [['position' => 1, 'card' => 'the-sun', 'rings_true' => null], ['position' => 1, 'card' => 'the-moon', 'rings_true' => null]],
        ['spreads.0' => 'A spread in this backup fills the same position twice.'],
    ],
    'the card it is laid on' => [
        [['position' => 1, 'card' => 'the-tower', 'rings_true' => null]],
        ['spreads.0' => 'A spread in this backup holds the card it is laid on.'],
    ],
    'a position past ten' => [
        [['position' => 11, 'card' => 'the-sun', 'rings_true' => null]],
        ['spreads.0.cards.0.position'],
    ],
    'a card this deck does not have' => [
        [['position' => 1, 'card' => 'the-ghost', 'rings_true' => null]],
        ['backup'],
    ],
]);

it('refuses a backup that names a card this deck does not have, and writes nothing', function () {
    $backup = json_encode([
        'version' => 1,
        'days' => [[
            'date' => '2026-02-05',
            'event_note' => null,
            'reading' => ['card' => 'the-ghost', 'jumpers' => [], 'clarifiers' => []],
            'themes' => [],
        ]],
        'card_notes' => [],
    ]);

    $this->actingAs($this->user)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $backup)])
        ->assertSessionHasErrors('backup');

    expect(Day::count())->toBe(0);
});

it('refuses a file that is not JSON', function () {
    $this->actingAs($this->user)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', 'not a backup')])
        ->assertSessionHasErrors('backup');
});

it('refuses a backup from a version it does not understand', function () {
    $backup = json_encode(['version' => 99, 'days' => [], 'card_notes' => []]);

    $this->actingAs($this->user)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $backup)])
        ->assertSessionHasErrors('version');
});

it('exports only the signed-in member\'s days and notes, with the notes readable', function () {
    recordedDay();

    $other = User::factory()->create();
    $this->actingAs($other);
    Day::factory()->onDate('2026-02-05')->create(['event_note' => 'Someone else\'s secret']);
    app(MemberDeck::class)->saveNote(Card::where('slug', 'the-sun')->sole(), 'Not yours to read');

    $this->actingAs($this->user);
    $json = $this->get(route('export.json'))->json();
    $daysCsv = $this->get(route('export.days'))->getContent();
    $notesCsv = $this->get(route('export.card-notes'))->getContent();

    expect($json['days'])->toHaveCount(1)
        ->and($json['days'][0]['event_note'])->toBe('Post late')
        ->and($json['card_notes'])->toBe([['card' => 'the-aeon', 'note' => 'Renewal']])
        ->and(json_encode($json))->not->toContain('secret')->not->toContain('Not yours')
        ->and($daysCsv)->not->toContain('secret')
        ->and($notesCsv)->not->toContain('Not yours');
});

it('restores another member\'s export as the restoring member\'s own copies, leaving the exporter alone', function () {
    recordedDay();
    $backup = $this->get(route('export.json'))->getContent();

    $other = User::factory()->create();
    $this->actingAs($other)
        ->post(route('restore.store'), ['backup' => UploadedFile::fake()->createWithContent('backup.json', $backup)])
        ->assertRedirect(route('settings'));

    $theirs = Day::where('date', '2026-02-05')->sole();
    expect($theirs->user_id)->toBe($other->id)
        ->and($theirs->event_note)->toBe('Post late')
        ->and($theirs->reading->user_id)->toBe($other->id)
        ->and($theirs->themes->pluck('name')->all())->toBe(['Work'])
        ->and($theirs->themes->first()->user_id)->toBe($other->id)
        ->and(app(MemberDeck::class)->note(Card::where('slug', 'the-aeon')->sole()))->toBe('Renewal');

    $this->actingAs($this->user);
    $mine = Day::where('date', '2026-02-05')->sole();
    expect($mine->id)->not->toBe($theirs->id)
        ->and($mine->event_note)->toBe('Post late')
        ->and(Day::count())->toBe(1);
});
