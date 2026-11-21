<?php

use App\Models\User;
use App\Services\Sky;
use App\Services\SkyToday;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Date;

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

    $sky = app(SkyToday::class)->forInstant(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'));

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
    $sky = app(SkyToday::class)->forInstant(CarbonImmutable::parse('2026-11-20 09:00', 'Europe/London'));

    expect($sky['cards'])->toBe([])
        ->and($sky['sun']['sign'])->toBe('Scorpio');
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
        ->and($sky['cards'])->toHaveCount(3);
});
