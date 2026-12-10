<?php

use App\Models\User;
use App\SeasonDefinition;
use App\Services\AppSettings;
use App\Services\Sky;
use App\Services\SkyToday;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Date;

/*
 * The season on Today carries the member's own image of it, if they have one, so a member is signed in.
 */
beforeEach(fn () => $this->actingAs(User::factory()->create()));

afterEach(fn () => Date::setTestNow());

function utc(string $moment): CarbonImmutable
{
    return CarbonImmutable::parse($moment, 'UTC');
}

it('puts the Sun and Moon together at a total solar eclipse', function (string $moment, float $longitude) {
    $at = utc($moment);

    expect(Sky::illuminationAt($at))->toBeLessThan(0.001)
        ->and(Sky::moonLongitudeAt($at))->toEqualWithDelta($longitude, 0.5)
        ->and(Sky::phaseFor(Sky::elongationAt($at))['key'])->toBe('new_moon');
})->with([
    '21 August 2017, 28 degrees Leo' => ['2017-08-21 18:30:00', 148.8],
    '8 April 2024, 19 degrees Aries' => ['2024-04-08 18:21:00', 19.4],
]);

it('puts the Moon opposite the Sun at a lunar eclipse', function (string $moment, float $longitude) {
    $at = utc($moment);

    expect(Sky::illuminationAt($at))->toBeGreaterThan(0.999)
        ->and(Sky::moonLongitudeAt($at))->toEqualWithDelta($longitude, 0.5)
        ->and(Sky::phaseFor(Sky::elongationAt($at))['key'])->toBe('full_moon');
})->with([
    '31 January 2018' => ['2018-01-31 13:27:00', 131.7],
    '21 January 2000' => ['2000-01-21 04:44:00', 120.5],
]);

it('names the eight phases by the Moon\'s angle from the Sun', function (float $elongation, string $key, bool $waxing) {
    expect(Sky::phaseFor($elongation))->toMatchArray(['key' => $key, 'waxing' => $waxing]);
})->with([
    [0.0, 'new_moon', true],
    [22.4, 'new_moon', true],
    [22.6, 'waxing_crescent', true],
    [45.0, 'waxing_crescent', true],
    [90.0, 'first_quarter', true],
    [135.0, 'waxing_gibbous', true],
    [179.9, 'full_moon', true],
    [180.0, 'full_moon', false],
    [225.0, 'waning_gibbous', false],
    [270.0, 'last_quarter', false],
    [315.0, 'waning_crescent', false],
    [337.4, 'waning_crescent', false],
    [337.6, 'new_moon', false],
    [359.9, 'new_moon', false],
]);

it('lights half the disc at the quarters and ages the Moon by the mean month', function () {
    expect(Sky::ageFor(0))->toBe(0.0)
        ->and(Sky::ageFor(180))->toEqualWithDelta(Sky::SYNODIC_MONTH / 2, 1e-9)
        ->and(Sky::ageFor(540))->toEqualWithDelta(Sky::SYNODIC_MONTH / 2, 1e-9);
});

it('finds the next new and full moons', function () {
    $from = utc('2026-02-10 12:00:00');

    $new = Sky::nextElongation($from, 0);
    $full = Sky::nextElongation($from, 180);

    expect($new->toDateString())->toBe('2026-02-17')
        ->and($full->toDateString())->toBe('2026-03-03')
        ->and(Sky::illuminationAt($new))->toBeLessThan(0.0001)
        ->and(Sky::illuminationAt($full))->toBeGreaterThan(0.9999);
});

it('finds the moment the Sun enters its next sign', function () {
    $entry = Sky::nextSunSignEntry(utc('2026-11-20 09:00:00'));

    expect($entry->toDateString())->toBe('2026-11-22')
        ->and(Sky::nextSunSignEntry(utc('2026-03-25 12:00:00'))->toDateString())->toBe('2026-04-20')
        ->and(Sky::nextSunSignEntry(utc('2026-12-25 12:00:00'))->toDateString())->toBe('2027-01-20');
});

it('describes the sky now for the Today card', function () {
    $this->seed(DeckSeeder::class);

    $sky = app(SkyToday::class)->forInstant(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'), SeasonDefinition::Meteorological);

    expect($sky['sun'])->toMatchArray(['sign' => 'Scorpio', 'degree' => 28])
        ->and($sky['sun']['enters'])->toMatchArray(['sign' => 'Sagittarius', 'date' => '2026-11-22', 'label' => '22 Nov', 'days' => 2])
        ->and($sky['phase']['illumination'])->toBeBetween(0, 100)
        ->and($sky['next']['newMoon']['days'])->toBeGreaterThanOrEqual(0)
        ->and($sky['next']['fullMoon']['days'])->toBeGreaterThanOrEqual(0)
        ->and(collect($sky['cards'])->pluck('role')->all())->toBe(['Decan card', 'Sun-sign Atu', 'Court card'])
        ->and(collect($sky['cards'])->pluck('name')->all())->toBe(['Seven of Cups', 'Death', 'Knight of Wands'])
        ->and($sky['cards'][1]['url'])->toBe(route('cards.show', 'death'));
});

it('gives no cards before the deck has been seeded', function () {
    $sky = app(SkyToday::class)->forInstant(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'), SeasonDefinition::Meteorological);

    expect($sky['cards'])->toBe([])
        ->and($sky['sun']['sign'])->toBe('Scorpio');
});

it('places the day in its season under each definition, with the season that follows', function (SeasonDefinition $definition, array $season) {
    $sky = app(SkyToday::class)->forInstant(CarbonImmutable::parse('2026-12-09 09:00', 'Europe/London'), $definition);

    expect($sky['season'])->toBe([...$season, 'image' => asset("images/seasons/{$season['image']}")]);
})->with([
    'meteorological' => [SeasonDefinition::Meteorological, [
        'key' => 'winter',
        'name' => 'Winter',
        'label' => 'Winter 2026/27',
        'definition' => 'Meteorological',
        'image' => 'winter.webp',
        'start' => ['date' => '2026-12-01', 'label' => '1 Dec 2026'],
        'end' => ['date' => '2027-02-28', 'label' => '28 Feb 2027'],
        'day' => 9,
        'length' => 90,
        'next' => ['name' => 'Spring', 'date' => '2027-03-01', 'label' => '1 Mar', 'days' => 82],
    ]],
    'astronomical' => [SeasonDefinition::Astronomical, [
        'key' => 'autumn',
        'name' => 'Autumn',
        'label' => 'Autumn 2026',
        'definition' => 'Astronomical',
        'image' => 'astronomical-autumn.webp',
        'start' => ['date' => '2026-09-23', 'label' => '23 Sep 2026'],
        'end' => ['date' => '2026-12-20', 'label' => '20 Dec 2026'],
        'day' => 78,
        'length' => 89,
        'next' => ['name' => 'Winter', 'date' => '2026-12-21', 'label' => '21 Dec', 'days' => 12],
    ]],
    'Celtic fire festivals' => [SeasonDefinition::Celtic, [
        'key' => 'samhain',
        'name' => 'Samhain',
        'label' => 'Samhain 2026/27',
        'definition' => 'Celtic fire festivals',
        'image' => 'samhain.webp',
        'start' => ['date' => '2026-11-01', 'label' => '1 Nov 2026'],
        'end' => ['date' => '2027-01-31', 'label' => '31 Jan 2027'],
        'day' => 39,
        'length' => 92,
        'next' => ['name' => 'Imbolc', 'date' => '2027-02-01', 'label' => '1 Feb', 'days' => 54],
    ]],
]);

it('counts the opening day as the first of a season and the last day as its last', function () {
    $sky = app(SkyToday::class);

    $opening = $sky->forInstant(CarbonImmutable::parse('2026-12-01 00:30', 'Europe/London'), SeasonDefinition::Meteorological)['season'];
    $closing = $sky->forInstant(CarbonImmutable::parse('2027-02-28 23:30', 'Europe/London'), SeasonDefinition::Meteorological)['season'];

    expect($opening)->toMatchArray(['name' => 'Winter', 'day' => 1, 'length' => 90])
        ->and($closing)->toMatchArray(['name' => 'Winter', 'day' => 90])
        ->and($closing['next'])->toMatchArray(['name' => 'Spring', 'days' => 1]);
});

it('shows the season on the Today screen under the member\'s chosen definition', function () {
    Date::setTestNow(CarbonImmutable::parse('2026-12-09 09:00', 'Europe/London'));
    $this->actingAs(User::factory()->create());
    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Celtic);

    $season = $this->get(route('today'))->viewData('page')['props']['sky']['season'];

    expect($season)->toMatchArray(['name' => 'Samhain', 'definition' => 'Celtic fire festivals'])
        ->and($season['next']['name'])->toBe('Imbolc');
});

it('sends the sky to the Today screen', function () {
    $this->seed(DeckSeeder::class);
    Date::setTestNow(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'));

    $sky = $this->actingAs(User::factory()->create())
        ->get(route('today'))
        ->viewData('page')['props']['sky'];

    expect($sky['sun']['sign'])->toBe('Scorpio')
        ->and($sky['moon']['sign'])->toBeIn(['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'])
        ->and($sky['phase'])->toHaveKeys(['key', 'name', 'waxing', 'illumination', 'age', 'elongation'])
        ->and($sky['season'])->toMatchArray(['name' => 'Autumn', 'definition' => 'Meteorological'])
        ->and($sky['cards'])->toHaveCount(3);
});
