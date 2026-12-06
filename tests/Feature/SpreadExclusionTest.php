<?php

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Day;
use App\Models\Spread;
use App\Models\User;
use App\Services\SpreadWriter;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Carbon;

/*
 * Spreads are kept in their own tables, so nothing that reads the daily record sees them: the statistics, the
 * draw counts on cards, a card's appearances, the calendar and the Notes page.
 */
beforeEach(function () {
    $this->seed(DeckSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-06 09:00', 'Europe/London'));
    $this->member = User::factory()->create();
    $this->actingAs($this->member);

    dailyDrawOn('2026-11-20', 'the-tower', 'Watch the post');
    dailyDrawOn('2026-11-27', 'the-tower');
    dailyDrawOn('2026-12-01', 'the-tower');
    dailyDrawOn('2026-12-06', 'five-of-wands', 'Dentist at four');
});

afterEach(fn () => Carbon::setTestNow());

function dailyDrawOn(string $date, string $slug, ?string $eventNote = null): Day
{
    $day = Day::factory()->onDate($date)->create(['event_note' => $eventNote]);
    $day->reading()->create(['card_id' => Card::where('slug', $slug)->sole()->id]);

    return $day;
}

/**
 * A page's props as the member sees it.
 *
 * @return array<string, mixed>
 */
function pagePropsAt(string $url): array
{
    return test()->get($url)->assertOk()->viewData('page')['props'];
}

/**
 * Lay a complete spread on today's card through SpreadWriter, as the spread page does.
 *
 * @param  list<string>  $slugs
 */
function laySpreadOn(string $significator, array $slugs): Spread
{
    $writer = app(SpreadWriter::class);
    $spread = Spread::factory()->create(['significator_card_id' => Card::where('slug', $significator)->sole()->id]);

    foreach ($slugs as $index => $slug) {
        $writer->place($spread, CelticCrossPosition::from($index + 1), Card::where('slug', $slug)->sole());
    }

    return $spread->refresh();
}

const SPREAD_OF_MAJORS_AND_CUPS = [
    'the-tower', 'the-star', 'the-moon', 'the-sun', 'the-aeon',
    'ace-of-cups', 'two-of-cups', 'three-of-cups', 'four-of-cups', 'queen-of-swords',
];

it('leaves the draw counts on cards as they were', function () {
    $cardsBefore = collect(pagePropsAt(route('cards'))['cards'])->keyBy('slug');
    expect($cardsBefore['the-tower']['draws'])->toBe(['main' => 3, 'jumper' => 0, 'clarifier' => 0]);

    $spread = laySpreadOn('five-of-wands', SPREAD_OF_MAJORS_AND_CUPS);
    expect($spread->isComplete())->toBeTrue();

    $cardsAfter = collect(pagePropsAt(route('cards'))['cards'])->keyBy('slug');
    expect($cardsAfter['the-tower']['draws'])->toBe(['main' => 3, 'jumper' => 0, 'clarifier' => 0])
        ->and($cardsAfter['five-of-wands']['draws'])->toBe(['main' => 1, 'jumper' => 0, 'clarifier' => 0])
        ->and($cardsAfter->pluck('draws')->all())->toBe($cardsBefore->pluck('draws')->all())
        ->and(pagePropsAt(route('cards.show', 'the-tower'))['card']['draws'])->toBe(['main' => 3, 'jumper' => 0, 'clarifier' => 0]);
});

it('leaves the statistics as they were', function () {
    $periods = [route('stats'), route('stats', ['period' => 'all']), route('stats', ['period' => 'all', 'clarifiers' => 1])];
    $before = array_map(fn (string $url): array => pagePropsAt($url)['suitCounts'], $periods);

    laySpreadOn('five-of-wands', SPREAD_OF_MAJORS_AND_CUPS);

    expect(array_map(fn (string $url): array => pagePropsAt($url)['suitCounts'], $periods))->toBe($before);
});

it('lists no appearances for a card that has appeared only in spreads', function () {
    $before = pagePropsAt(route('cards.show', 'ace-of-cups'))['appearances'];

    laySpreadOn('five-of-wands', SPREAD_OF_MAJORS_AND_CUPS);

    expect(pagePropsAt(route('cards.show', 'ace-of-cups'))['appearances'])->toBe($before)
        ->and(collect($before)->flatten()->filter())->toBeEmpty();
});

it('leaves the calendar and the Notes page as they were', function () {
    $pages = [
        '/calendar/2026/12',
        '/calendar/2026/11',
        '/calendar/2026/12?view=list',
        route('notes'),
    ];
    $before = array_map(pagePropsAt(...), $pages);

    laySpreadOn('five-of-wands', SPREAD_OF_MAJORS_AND_CUPS);
    laySpreadOn('five-of-wands', array_reverse(SPREAD_OF_MAJORS_AND_CUPS));

    expect(array_map(pagePropsAt(...), $pages))->toEqual($before)
        ->and(collect($before[0]['weeks'])->flatten(1)->filter(fn (array $cell): bool => $cell['card'] !== null)->pluck('date')->all())->toBe(['2026-12-01', '2026-12-06'])
        ->and(collect($before[3]['notes'])->pluck('date')->all())->toBe(['2026-12-06', '2026-11-20']);
});
