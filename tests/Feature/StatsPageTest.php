<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\ReadingCard;
use App\Models\User;
use App\SeasonDefinition;
use App\Services\AppSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Date;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    Date::setTestNow(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'));
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

afterEach(fn () => Date::setTestNow());

/**
 * A day with a main card, and optionally a jumper and a clarifier.
 */
function statsDay(string $date, string $card, ?string $jumper = null, ?string $clarifier = null): Day
{
    $day = Day::factory()->onDate($date)->create();
    $reading = $day->reading()->create(['card_id' => Card::where('slug', $card)->sole()->id]);

    foreach (['jumper' => $jumper, 'clarifier' => $clarifier] as $kind => $slug) {
        if ($slug !== null) {
            ReadingCard::create([
                'reading_id' => $reading->id,
                'card_id' => Card::where('slug', $slug)->sole()->id,
                'kind' => $kind,
                'position' => 1,
            ]);
        }
    }

    return $day;
}

/**
 * @param  array<string, mixed>  $query
 * @return array<string, mixed>
 */
function statsProps(mixed $test, array $query = []): array
{
    return $test->actingAs($test->user)->get(route('stats', $query))->viewData('page')['props'];
}

it('opens on the current season, counting main cards only', function () {
    statsDay('2026-11-03', 'ace-of-wands', jumper: 'the-tower', clarifier: 'two-of-cups');
    statsDay('2026-10-04', 'the-tower');
    statsDay('2026-08-30', 'four-of-disks');

    $props = statsProps($this);

    expect($props['period']['kind'])->toBe('season')
        ->and($props['period']['label'])->toBe('Autumn 2026')
        ->and($props['mode'])->toBe('Main cards only')
        ->and($props['suitCounts']['totals']['counts'])->toBe(['wands' => 1, 'majors' => 1, 'swords' => 0, 'cups' => 0, 'disks' => 0])
        ->and($props['suitCounts']['totals']['total'])->toBe(2);
});

it('adds clarifiers when asked, and never counts jumpers', function () {
    statsDay('2026-11-03', 'ace-of-wands', jumper: 'the-tower', clarifier: 'two-of-cups');

    $props = statsProps($this, ['clarifiers' => 1]);

    expect($props['mode'])->toBe('Main cards and clarifiers')
        ->and($props['controls']['clarifiers'])->toBeTrue()
        ->and($props['suitCounts']['totals']['counts'])->toBe(['wands' => 1, 'majors' => 0, 'swords' => 0, 'cups' => 1, 'disks' => 0]);
});

it('counts suits month by month and names each month\'s dominant suit', function () {
    statsDay('2026-09-01', 'ace-of-wands');
    statsDay('2026-09-02', 'two-of-cups');
    statsDay('2026-09-03', 'the-tower');
    statsDay('2026-10-01', 'four-of-disks');
    statsDay('2026-10-02', 'four-of-disks');
    statsDay('2026-10-03', 'three-of-swords');

    $months = statsProps($this, ['period' => 'season', 'date' => '2026-10-15'])['suitCounts']['months'];

    expect(collect($months)->pluck('label')->all())->toBe(['Sep 2026', 'Oct 2026', 'Nov 2026'])
        ->and($months[0]['counts'])->toBe(['wands' => 1, 'majors' => 1, 'swords' => 0, 'cups' => 1, 'disks' => 0])
        ->and($months[0]['dominant'])->toBe(['Wands', 'Cups'])
        ->and($months[1]['dominant'])->toBe(['Disks'])
        ->and($months[2]['total'])->toBe(0)
        ->and($months[2]['dominant'])->toBe([]);
});

it('tests the period\'s counts against the deck, and declines when there are too few draws', function () {
    statsDay('2026-11-03', 'ace-of-wands');

    $test = statsProps($this)['suitCounts']['test'];

    expect($test['verdict'])->toBe('too_few')
        ->and($test['pValue'])->toBeNull()
        ->and(collect($test['rows'])->pluck('label')->all())->toBe(['Wands', 'Major Arcana', 'Swords', 'Cups', 'Disks'])
        ->and(collect($test['rows'])->firstWhere('key', 'majors')['expectedShare'])->toBe(28.2);
});

it('compares the period with the one before, unless switched off', function () {
    statsDay('2026-08-05', 'ace-of-wands');
    statsDay('2026-08-06', 'ace-of-wands');
    statsDay('2026-08-07', 'the-tower');
    statsDay('2026-11-05', 'ace-of-wands');
    statsDay('2026-11-06', 'two-of-cups');

    $with = statsProps($this)['comparison'];
    $rows = collect($with['rows'])->keyBy('key');

    expect($with['period']['label'])->toBe('Summer 2026')
        ->and($with['total'])->toBe(3)
        ->and($rows['wands']['current'])->toBe(1)
        ->and($rows['wands']['previous'])->toBe(2)
        ->and($rows['wands']['currentShare'])->toBe(50.0)
        ->and($rows['wands']['previousShare'])->toBe(66.7)
        ->and($rows['wands']['change'])->toBe(-16.7)
        ->and($rows['cups']['change'])->toBe(50.0)
        ->and(statsProps($this, ['compare' => 0])['comparison'])->toBeNull();
});

it('has nothing to compare all time with', function () {
    statsDay('2026-11-05', 'ace-of-wands');

    $props = statsProps($this, ['period' => 'all']);

    expect($props['period']['label'])->toBe('All time')
        ->and($props['period']['start'])->toBe('2026-11-05')
        ->and($props['comparison'])->toBeNull()
        ->and($props['controls']['canCompare'])->toBeFalse()
        ->and($props['controls']['previousUrl'])->toBeNull()
        ->and($props['controls']['nextUrl'])->toBeNull();
});

it('counts a custom range between two dates', function () {
    statsDay('2026-10-04', 'ace-of-wands');
    statsDay('2026-10-10', 'the-tower');
    statsDay('2026-10-20', 'two-of-cups');

    $props = statsProps($this, ['period' => 'custom', 'from' => '2026-10-01', 'to' => '2026-10-15']);

    expect($props['period']['label'])->toBe('1 Oct – 15 Oct 2026')
        ->and($props['suitCounts']['totals']['total'])->toBe(2)
        ->and($props['comparison']['period']['label'])->toBe('16 Sep – 30 Sep 2026');
});

it('lets the season setting change what the Season period covers', function () {
    statsDay('2026-10-20', 'ace-of-wands');

    $meteorological = statsProps($this, ['period' => 'season']);

    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Celtic);

    $celtic = statsProps($this, ['period' => 'season']);

    expect($meteorological['period']['label'])->toBe('Autumn 2026')
        ->and($meteorological['season'])->toBe(['definition' => 'Meteorological', 'current' => 'Autumn 2026'])
        ->and($celtic['period']['label'])->toBe('Samhain 2026/27')
        ->and($celtic['period']['start'])->toBe('2026-11-01')
        ->and($celtic['season']['definition'])->toBe('Celtic fire festivals')
        ->and($celtic['suitCounts']['totals']['total'])->toBe(0);
});

it('steps between periods, but not into the future', function () {
    $autumn = statsProps($this)['controls'];
    $summer = statsProps($this, ['date' => '2026-07-15'])['controls'];

    expect($autumn['previousUrl'])->toContain('period=season')->toContain('date=2026-06-01')
        ->and($autumn['nextUrl'])->toBeNull()
        ->and($autumn['currentUrl'])->toContain('date=2026-09-01')
        ->and($summer['nextUrl'])->toContain('date=2026-09-01');
});

it('offers no week or month, which never hold enough draws to judge', function () {
    expect(collect(statsProps($this)['controls']['kinds'])->pluck('value')->all())
        ->toBe(['season', 'year', 'all', 'custom']);

    $this->actingAs($this->user)->get(route('stats', ['period' => 'week']))->assertSessionHasErrors('period');
    $this->actingAs($this->user)->get(route('stats', ['period' => 'month']))->assertSessionHasErrors('period');
});

it('rejects a period or date it does not understand', function () {
    $this->actingAs($this->user)->get(route('stats', ['period' => 'fortnight']))->assertSessionHasErrors('period');
    $this->actingAs($this->user)->get(route('stats', ['date' => 'yesterday']))->assertSessionHasErrors('date');
});

it('keeps the page private', function () {
    auth()->forgetGuards();

    $this->get(route('stats'))->assertRedirect(route('login'));
});
