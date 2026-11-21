<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\Theme;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-10-20 09:00', 'Europe/London'));
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * The calendar list's props for the given query.
 *
 * @param  array<string, string>  $query
 * @return array<string, mixed>
 */
function searchList(array $query): array
{
    return test()->get('/calendar/2026/10?'.http_build_query(['view' => 'list', ...$query]))
        ->assertOk()
        ->viewData('page')['props'];
}

/**
 * @param  array<string, mixed>  $props
 * @return list<string>
 */
function searchedDates(array $props): array
{
    return array_column($props['days']['data'], 'date');
}

it('finds a word in an encrypted event note, ignoring case', function () {
    Day::factory()->onDate('2026-10-12')->create(['event_note' => 'rain all afternoon']);
    Day::factory()->onDate('2026-10-13')->create(['event_note' => 'Sun all day']);

    expect(searchedDates(searchList(['q' => 'Rain'])))->toBe(['2026-10-12']);
});

it('searches outcomes, questions and interpretation notes too', function () {
    Day::factory()->onDate('2026-10-10')->create(['outcome_note' => 'A letter about the flat']);
    $questioned = Day::factory()->onDate('2026-10-11')->create();
    $questioned->reading()->create(['card_id' => Card::where('slug', 'the-tower')->sole()->id, 'question' => 'Should I move FLATS?']);
    $interpreted = Day::factory()->onDate('2026-10-12')->create();
    $interpreted->reading()->create(['card_id' => Card::where('slug', 'the-moon')->sole()->id, 'interpretation_notes' => 'Flatter the sea']);
    Day::factory()->onDate('2026-10-13')->create(['event_note' => 'Nothing to see']);

    expect(searchedDates(searchList(['q' => 'flat'])))->toBe(['2026-10-12', '2026-10-11', '2026-10-10']);
});

it('pages through matches a page at a time', function () {
    foreach (range(1, 45) as $offset) {
        Day::factory()->onDate(CarbonImmutable::parse('2026-01-01')->addDays($offset)->toDateString())
            ->create(['event_note' => "rain, day {$offset}"]);
    }
    Day::factory()->onDate('2026-10-01')->create(['event_note' => 'dry']);

    $first = searchList(['q' => 'rain']);
    $second = searchList(['q' => 'rain', 'page' => '2']);

    expect($first['days']['data'])->toHaveCount(40)
        ->and($first['days']['prev_page_url'])->toBeNull()
        ->and($first['days']['next_page_url'])->toContain('q=rain')->toContain('page=2')
        ->and($second['days']['data'])->toHaveCount(5)
        ->and($second['days']['prev_page_url'])->toContain('page=1')
        ->and($second['days']['next_page_url'])->toBeNull()
        ->and(array_intersect(searchedDates($first), searchedDates($second)))->toBe([]);
});

it('lists every day when there is no search term', function () {
    Day::factory()->onDate('2026-10-12')->create(['event_note' => 'rain all afternoon']);
    Day::factory()->onDate('2026-10-13')->create(['event_note' => 'Sun all day']);

    expect(searchedDates(searchList([])))->toBe(['2026-10-13', '2026-10-12']);
});

it('filters by a theme written in a different case', function () {
    $tagged = Day::factory()->onDate('2026-10-12')->create(['event_note' => 'Paid']);
    $tagged->themes()->attach(Theme::findOrCreateByName('money'));
    Day::factory()->onDate('2026-10-13')->create(['event_note' => 'Untagged']);

    expect(searchedDates(searchList(['theme' => 'Money'])))->toBe(['2026-10-12']);
});

it('reuses an existing theme when the same name comes in a different case with spaces', function () {
    $existing = Theme::findOrCreateByName('money');

    $this->put(route('days.evening.update', '2026-10-12'), [
        'outcome_note' => 'Paid at last',
        'resonated' => true,
        'themes' => [' MONEY '],
    ])->assertRedirect();

    expect(Theme::query()->count())->toBe(1)
        ->and(Day::where('date', '2026-10-12')->sole()->themes->pluck('id')->all())->toBe([$existing->id]);
});

it('lists theme names alphabetically, ignoring case', function () {
    foreach (['work', 'Money', 'family'] as $name) {
        Theme::findOrCreateByName($name);
    }

    $dayPage = $this->get(route('days.edit', '2026-10-12'))->viewData('page')['props'];

    expect(searchList([])['options']['themes'])->toBe(['family', 'Money', 'work'])
        ->and($dayPage['themeNames'])->toBe(['family', 'Money', 'work']);
});
