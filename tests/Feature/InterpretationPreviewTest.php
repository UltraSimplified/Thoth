<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\User;
use Database\Seeders\DeckSeeder;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function readingWithNotes(string $date, string $slug, ?string $notes): Day
{
    $day = Day::factory()->onDate($date)->create(['event_note' => 'Watch for reflections.']);
    $day->reading()->create([
        'card_id' => Card::where('slug', $slug)->sole()->id,
        'interpretation_notes' => $notes,
    ]);

    return $day;
}

function tileFor(array $weeks, string $date): array
{
    return collect($weeks)->flatten(1)->firstWhere('date', $date);
}

it('previews interpretation notes, ignoring blank ones and cutting long ones', function () {
    $short = readingWithNotes('2026-06-01', 'the-moon', "  Reflections, not answers.  \n");
    $blank = readingWithNotes('2026-06-02', 'the-star', "   \n ");
    $long = readingWithNotes('2026-06-03', 'the-sun', str_repeat('a', 1000));
    $none = readingWithNotes('2026-06-04', 'the-aeon', null);

    expect($short->reading->interpretationPreview())->toBe('Reflections, not answers.')
        ->and($blank->reading->interpretationPreview())->toBeNull()
        ->and($none->reading->interpretationPreview())->toBeNull()
        ->and($long->reading->interpretationPreview())->toBe(str_repeat('a', 600).'…');
});

it('sends the interpretation, draw counts and birth roles with each calendar tile', function () {
    $this->actingAs($this->user)->patch(route('settings.update'), ['birth_date' => '1970-10-28']);

    readingWithNotes('2026-06-01', 'five-of-cups', 'Disappointment, then a way through.');
    readingWithNotes('2026-06-02', 'the-moon', null);
    readingWithNotes('2026-06-09', 'five-of-cups', null);

    $weeks = $this->actingAs($this->user)
        ->get(route('calendar.month', ['year' => 2026, 'month' => 6]))
        ->viewData('page')['props']['weeks'];

    $noted = tileFor($weeks, '2026-06-01');
    $plain = tileFor($weeks, '2026-06-02');

    expect($noted['interpretation'])->toBe('Disappointment, then a way through.')
        ->and($noted['card']['draws'])->toBe(['main' => 2, 'jumper' => 0, 'clarifier' => 0])
        ->and($noted['card']['birthRoles'])->toBe(['Decan card'])
        ->and($plain['interpretation'])->toBeNull()
        ->and($plain['card']['birthRoles'])->toBe([])
        ->and(tileFor($weeks, '2026-06-03')['interpretation'])->toBeNull();
});

it('sends the same, and the 750words link, with each row of the list view', function () {
    readingWithNotes('2026-06-01', 'the-moon', 'What is seen only by reflection.');

    $row = $this->actingAs($this->user)
        ->get(route('calendar.month', ['year' => 2026, 'month' => 6, 'view' => 'list']))
        ->viewData('page')['props']['days']['data'][0];

    expect($row['interpretation'])->toBe('What is seen only by reflection.')
        ->and($row['card']['draws']['main'])->toBe(1)
        ->and($row['card']['suit'])->toBeNull()
        ->and($row['journalUrl'])->toBe('https://750words.com/account/stats/2026-06-01');
});

it('sends the interpretation and the 750words link with notes and card-page appearances', function () {
    $day = readingWithNotes('2026-06-01', 'the-moon', 'What is seen only by reflection.');
    $day->reading->jumpers()->create([
        'card_id' => Card::where('slug', 'the-star')->sole()->id,
        'kind' => 'jumper',
        'position' => 1,
    ]);

    $note = $this->actingAs($this->user)->get(route('notes'))->viewData('page')['props']['notes'][0];
    $moon = $this->actingAs($this->user)->get(route('cards.show', 'the-moon'))->viewData('page')['props']['appearances'][0];
    $star = $this->actingAs($this->user)->get(route('cards.show', 'the-star'))->viewData('page')['props']['appearances'][0];

    expect($note['interpretation'])->toBe('What is seen only by reflection.')
        ->and($note['journalUrl'])->toBe('https://750words.com/account/stats/2026-06-01')
        ->and($moon['role'])->toBe('main')
        ->and($moon['interpretation'])->toBe('What is seen only by reflection.')
        ->and($moon['journalUrl'])->toBe('https://750words.com/account/stats/2026-06-01')
        ->and($star['role'])->toBe('jumper')
        ->and($star['interpretation'])->toBeNull();
});
