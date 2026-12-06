<?php

use App\Models\Day;
use App\Models\User;
use App\SeasonDefinition;
use App\Services\AppSettings;
use App\Stats\Period;
use App\Stats\PeriodKind;
use App\Stats\Periods;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

function periodOn(PeriodKind $kind, string $date, ?SeasonDefinition $seasons = null): Period
{
    if ($seasons !== null) {
        app(AppSettings::class)->setSeasonDefinition($seasons);
    }

    return app(Periods::class)->resolve($kind, CarbonImmutable::parse($date));
}

/**
 * @return array{string, string, string}
 */
function spanOf(Period $period): array
{
    return [$period->label, $period->start->toDateString(), $period->end->toDateString()];
}

it('takes a year as the calendar says', function () {
    expect(spanOf(periodOn(PeriodKind::Year, '2026-11-20')))->toBe(['2026', '2026-01-01', '2026-12-31']);
});

it('follows the meteorological seasons by default, with winter crossing the new year', function () {
    expect(spanOf(periodOn(PeriodKind::Season, '2026-11-20')))->toBe(['Autumn 2026', '2026-09-01', '2026-11-30'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2026-12-01')))->toBe(['Winter 2026/27', '2026-12-01', '2027-02-28'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2027-01-15')))->toBe(['Winter 2026/27', '2026-12-01', '2027-02-28'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2027-03-01')))->toBe(['Spring 2027', '2027-03-01', '2027-05-31']);
});

it('opens the astronomical seasons on the day of each equinox and solstice', function (string $date, string $label, string $start) {
    expect(periodOn(PeriodKind::Season, $date, SeasonDefinition::Astronomical))
        ->label->toBe($label)
        ->and(periodOn(PeriodKind::Season, $date)->start->toDateString())->toBe($start);
})->with([
    'the day before the 2026 March equinox' => ['2026-03-19', 'Winter 2025/26', '2025-12-21'],
    'the 2026 March equinox' => ['2026-03-20', 'Spring 2026', '2026-03-20'],
    'the day before the 2026 June solstice' => ['2026-06-20', 'Spring 2026', '2026-03-20'],
    'the 2026 June solstice' => ['2026-06-21', 'Summer 2026', '2026-06-21'],
    'the day before the 2026 September equinox' => ['2026-09-22', 'Summer 2026', '2026-06-21'],
    'the 2026 September equinox, just after midnight BST' => ['2026-09-23', 'Autumn 2026', '2026-09-23'],
    'the day before the 2026 December solstice' => ['2026-12-20', 'Autumn 2026', '2026-09-23'],
    'the 2026 December solstice' => ['2026-12-21', 'Winter 2026/27', '2026-12-21'],
    'the 2025 September equinox' => ['2025-09-22', 'Autumn 2025', '2025-09-22'],
    'the 2025 March equinox' => ['2025-03-20', 'Spring 2025', '2025-03-20'],
]);

it('opens the Celtic seasons on the fire festivals, named for them', function () {
    expect(spanOf(periodOn(PeriodKind::Season, '2026-11-20', SeasonDefinition::Celtic)))
        ->toBe(['Samhain 2026/27', '2026-11-01', '2027-01-31'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2026-10-31')))->toBe(['Lughnasadh 2026', '2026-08-01', '2026-10-31'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2027-02-01')))->toBe(['Imbolc 2027', '2027-02-01', '2027-04-30'])
        ->and(spanOf(periodOn(PeriodKind::Season, '2027-05-01')))->toBe(['Beltane 2027', '2027-05-01', '2027-07-31']);
});

it('puts the same date in a different season when the setting changes', function () {
    $labels = collect(SeasonDefinition::cases())
        ->map(fn (SeasonDefinition $definition): string => periodOn(PeriodKind::Season, '2026-11-20', $definition)->label)
        ->all();

    expect($labels)->toBe(['Autumn 2026', 'Autumn 2026', 'Samhain 2026/27']);

    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Celtic);

    expect(app(Periods::class)->seasonLabelOn(CarbonImmutable::parse('2026-11-20')))->toBe('Samhain 2026/27');
});

it('starts all time on the first day with an entry, and has no period before it', function () {
    Day::factory()->onDate('2026-01-14')->create();
    Day::factory()->onDate('2026-03-02')->create();

    $period = periodOn(PeriodKind::AllTime, '2026-11-20');

    expect(spanOf($period))->toBe(['All time', '2026-01-14', '2026-11-20'])
        ->and(app(Periods::class)->previous($period))->toBeNull()
        ->and(app(Periods::class)->next($period))->toBeNull();
});

it('runs a custom period between two dates, whichever way round they are given', function () {
    $periods = app(Periods::class);

    $forwards = $periods->resolve(PeriodKind::Custom, CarbonImmutable::parse('2026-11-20'), CarbonImmutable::parse('2026-10-05'), CarbonImmutable::parse('2026-10-18'));
    $backwards = $periods->resolve(PeriodKind::Custom, CarbonImmutable::parse('2026-11-20'), CarbonImmutable::parse('2026-10-18'), CarbonImmutable::parse('2026-10-05'));

    expect(spanOf($forwards))->toBe(['5 Oct – 18 Oct 2026', '2026-10-05', '2026-10-18'])
        ->and(spanOf($backwards))->toBe(spanOf($forwards))
        ->and($forwards->dayCount())->toBe(14);
});

it('defaults a custom period to the 30 days ending on the anchor', function () {
    $period = periodOn(PeriodKind::Custom, '2026-11-20');

    expect(spanOf($period))->toBe(['22 Oct – 20 Nov 2026', '2026-10-22', '2026-11-20'])
        ->and($period->dayCount())->toBe(30);
});

it('steps to the previous and next period of the same kind', function () {
    $periods = app(Periods::class);

    $season = periodOn(PeriodKind::Season, '2026-11-20', SeasonDefinition::Meteorological);
    $winter = periodOn(PeriodKind::Season, '2027-01-10');
    $custom = $periods->resolve(PeriodKind::Custom, CarbonImmutable::parse('2026-11-20'), CarbonImmutable::parse('2026-10-05'), CarbonImmutable::parse('2026-10-18'));

    expect(spanOf($periods->previous($season)))->toBe(['Summer 2026', '2026-06-01', '2026-08-31'])
        ->and(spanOf($periods->next($season)))->toBe(['Winter 2026/27', '2026-12-01', '2027-02-28'])
        ->and(spanOf($periods->previous($winter)))->toBe(['Autumn 2026', '2026-09-01', '2026-11-30'])
        ->and(spanOf($periods->previous(periodOn(PeriodKind::Year, '2026-06-01'))))->toBe(['2025', '2025-01-01', '2025-12-31'])
        ->and(spanOf($periods->next(periodOn(PeriodKind::Year, '2026-06-01'))))->toBe(['2027', '2027-01-01', '2027-12-31'])
        ->and(spanOf($periods->previous($custom)))->toBe(['21 Sep – 4 Oct 2026', '2026-09-21', '2026-10-04'])
        ->and($periods->next($custom))->toBeNull();
});

it('splits a period into the calendar months it touches, cut to the period', function () {
    $period = app(Periods::class)->resolve(PeriodKind::Custom, CarbonImmutable::parse('2026-11-20'), CarbonImmutable::parse('2026-10-26'), CarbonImmutable::parse('2026-11-01'));

    $buckets = collect($period->monthBuckets())->map(fn (array $bucket): array => [
        $bucket['label'], $bucket['start']->toDateString(), $bucket['end']->toDateString(),
    ])->all();

    expect($buckets)->toBe([
        ['Oct 2026', '2026-10-26', '2026-10-31'],
        ['Nov 2026', '2026-11-01', '2026-11-01'],
    ]);

    expect(periodOn(PeriodKind::Year, '2026-06-01')->monthBuckets())->toHaveCount(12);
});
