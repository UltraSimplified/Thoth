<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\Scopes\MemberScope;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Models\User;
use App\Models\UserCard;
use App\Services\DayWriter;
use App\Services\MemberDeck;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/*
 * Two members with readings on the same dates, with the same cards, overlapping themes, card notes and scans.
 * Every page, count, search, filter and write must use only the signed-in member's records.
 */
beforeEach(function () {
    $this->seed(DeckSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-10-14 09:00', 'Europe/London'));
    Storage::fake('scans');

    $this->alice = User::factory()->create();
    $this->bob = User::factory()->create();
    $this->aeon = Card::where('slug', 'the-aeon')->sole();
    $cardId = fn (string $slug): int => Card::where('slug', $slug)->sole()->id;

    $this->actingAs($this->alice);
    foreach (['2026-10-11', '2026-10-12', '2026-10-13'] as $date) {
        $this->put(route('days.update', $date), [
            'card_id' => $this->aeon->id,
            'event_note' => "Alice's appointment on {$date}",
            'question' => "Alice's question",
            'interpretation_notes' => 'Alice reads renewal',
            'jumper_ids' => [$cardId('the-moon')],
            'clarifier_ids' => [],
        ])->assertRedirect();
    }
    $this->put(route('days.evening.update', '2026-10-12'), [
        'outcome_note' => 'Alice: it went well', 'resonated' => true, 'themes' => ['money', 'family'],
    ])->assertRedirect();
    $this->put(route('cards.note.update', 'the-aeon'), ['personal_note' => 'Alice on the Aeon'])->assertNoContent();
    $this->patch(route('settings.update'), ['birth_date' => '1970-10-28'])->assertRedirect();
    $this->patch(route('settings.update'), ['season_definition' => 'celtic'])->assertRedirect();
    Storage::disk('scans')->put("{$this->alice->id}/the-aeon.webp", 'alice scan');
    app(MemberDeck::class)->recordScan($this->aeon);

    $this->actingAs($this->bob);
    $this->put(route('days.update', '2026-10-12'), [
        'card_id' => $this->aeon->id,
        'event_note' => "Bob's errand",
        'question' => "Bob's question",
        'interpretation_notes' => 'Bob reads judgement',
        'jumper_ids' => [],
        'clarifier_ids' => [$cardId('the-sun')],
    ])->assertRedirect();
    $this->put(route('days.evening.update', '2026-10-12'), [
        'outcome_note' => 'Bob: nothing much', 'resonated' => false, 'themes' => ['Money', 'work'],
    ])->assertRedirect();
    $this->put(route('cards.note.update', 'the-aeon'), ['personal_note' => 'Bob on the Aeon'])->assertNoContent();
    app(DayWriter::class)->saveMorning(CarbonImmutable::parse('2026-09-01'), [
        'event_note' => null, 'card_id' => $cardId('ace-of-wands'), 'question' => null,
        'interpretation_notes' => null, 'jumper_ids' => [], 'clarifier_ids' => [],
    ]);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * A page's props as the given member sees them.
 *
 * @return array<string, mixed>
 */
function propsAs(User $member, string $url): array
{
    return test()->actingAs($member)->get($url)->assertOk()->viewData('page')['props'];
}

it('shows each member their own reading on a date both have used', function () {
    $alice = propsAs($this->alice, route('days.show', '2026-10-12'))['day'];
    $bob = propsAs($this->bob, route('days.show', '2026-10-12'))['day'];

    expect($alice['eventNote'])->toBe("Alice's appointment on 2026-10-12")
        ->and($alice['reading']['question'])->toBe("Alice's question")
        ->and($alice['reading']['jumpers'][0]['slug'])->toBe('the-moon')
        ->and($alice['reading']['clarifiers'])->toBe([])
        ->and($alice['themes'])->toBe(['family', 'money'])
        ->and($bob['eventNote'])->toBe("Bob's errand")
        ->and($bob['reading']['clarifiers'][0]['slug'])->toBe('the-sun')
        ->and($bob['outcomeNote'])->toBe('Bob: nothing much');

    expect(propsAs($this->bob, route('days.edit', '2026-10-12'))['day']['eventNote'])->toBe("Bob's errand")
        ->and(propsAs($this->bob, route('days.show', '2026-10-13'))['day'])->toBeNull()
        ->and(propsAs($this->alice, route('today'))['day'])->toBeNull();
});

it('gives a member saving a date another member has used a day of their own', function () {
    $days = Day::query()->withoutGlobalScope(MemberScope::class)->where('date', '2026-10-12')->get();

    expect($days)->toHaveCount(2)
        ->and($days->pluck('user_id')->sort()->values()->all())->toBe([$this->alice->id, $this->bob->id]);

    $this->actingAs($this->bob)->put(route('days.update', '2026-10-12'), [
        'card_id' => null, 'event_note' => 'Bob changed his mind', 'question' => null,
        'interpretation_notes' => null, 'jumper_ids' => [], 'clarifier_ids' => [],
    ]);

    $alice = propsAs($this->alice, route('days.show', '2026-10-12'))['day'];
    expect($alice['eventNote'])->toBe("Alice's appointment on 2026-10-12")
        ->and($alice['reading']['card']['slug'])->toBe('the-aeon')
        ->and($alice['outcomeNote'])->toBe('Alice: it went well');
});

it('fills each member\'s calendar with only their own days', function () {
    $cellsFor = fn (User $member) => collect(propsAs($member, '/calendar/2026/10')['weeks'])
        ->flatten(1)
        ->filter(fn (array $cell): bool => $cell['card'] !== null)
        ->pluck('date')
        ->values()
        ->all();

    expect($cellsFor($this->alice))->toBe(['2026-10-11', '2026-10-12', '2026-10-13'])
        ->and($cellsFor($this->bob))->toBe(['2026-10-12']);
});

it('searches and filters only the member\'s own days', function () {
    $dates = fn (User $member, array $query) => array_column(
        propsAs($member, '/calendar/2026/10?'.http_build_query(['view' => 'list', ...$query]))['days']['data'],
        'date',
    );

    expect($dates($this->bob, ['q' => 'appointment']))->toBe([])
        ->and($dates($this->alice, ['q' => 'appointment']))->toBe(['2026-10-13', '2026-10-12', '2026-10-11'])
        ->and($dates($this->alice, ['theme' => 'work']))->toBe([])
        ->and($dates($this->bob, ['theme' => 'money']))->toBe(['2026-10-12'])
        ->and(propsAs($this->alice, '/calendar/2026/10?view=list')['options']['themes'])->toBe(['family', 'money'])
        ->and(propsAs($this->bob, '/calendar/2026/10?view=list')['options']['themes'])->toBe(['Money', 'work']);
});

it('counts draws, appearances and notes per member', function () {
    $aeonFor = fn (User $member) => collect(propsAs($member, route('cards'))['cards'])->firstWhere('slug', 'the-aeon');

    expect($aeonFor($this->alice)['draws']['main'])->toBe(3)
        ->and($aeonFor($this->bob)['draws']['main'])->toBe(1)
        ->and($aeonFor($this->alice)['personalNote'])->toBe('Alice on the Aeon')
        ->and($aeonFor($this->bob)['personalNote'])->toBe('Bob on the Aeon')
        ->and($aeonFor($this->alice)['imageUrl'])->toStartWith(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']))
        ->and($aeonFor($this->bob)['imageUrl'])->toBe(asset('images/card-back.svg'));

    $alicePage = propsAs($this->alice, route('cards.show', 'the-aeon'));
    $bobPage = propsAs($this->bob, route('cards.show', 'the-aeon'));

    expect(array_column($alicePage['appearances'], 'date'))->toBe(['2026-10-13', '2026-10-12', '2026-10-11'])
        ->and(array_column($bobPage['appearances'], 'date'))->toBe(['2026-10-12'])
        ->and($bobPage['card']['personalNote'])->toBe('Bob on the Aeon');

    expect(UserCard::query()->withoutGlobalScope(MemberScope::class)->count())->toBe(2);
});

it('lists only the member\'s own event notes', function () {
    $notes = fn (User $member) => array_column(propsAs($member, route('notes'))['notes'], 'eventNote');

    expect($notes($this->bob))->toBe(["Bob's errand"])
        ->and($notes($this->alice))->toHaveCount(3)
        ->and(implode(' ', $notes($this->alice)))->not->toContain('Bob');
});

it('analyses only the member\'s own draws', function () {
    $totalFor = fn (User $member, array $query) => propsAs($member, route('stats', $query))['suitCounts']['totals']['total'];

    $september = ['period' => 'custom', 'from' => '2026-09-01', 'to' => '2026-09-30'];
    $october = ['period' => 'custom', 'from' => '2026-10-01', 'to' => '2026-10-31'];

    expect($totalFor($this->alice, $september))->toBe(0)
        ->and($totalFor($this->bob, $september))->toBe(1)
        ->and($totalFor($this->alice, $october))->toBe(3)
        ->and($totalFor($this->bob, $october))->toBe(1);
});

it('keeps each member\'s preferences and birth cards to themselves', function () {
    $this->actingAs($this->bob)->patch(route('settings.update'), ['season_definition' => 'astronomical']);

    $alice = propsAs($this->alice, route('settings'));
    $bob = propsAs($this->bob, route('settings'));

    expect($alice['settings']['birthDate'])->toBe('1970-10-28')
        ->and($alice['settings']['seasonDefinition'])->toBe('celtic')
        ->and($alice['birthCards'])->not->toBe([])
        ->and($bob['settings']['birthDate'])->toBeNull()
        ->and($bob['settings']['seasonDefinition'])->toBe('astronomical')
        ->and($bob['birthCards'])->toBe([]);
});

it('exports only the member\'s own data', function () {
    $alice = $this->actingAs($this->alice)->get(route('export.json'))->json();
    $bob = $this->actingAs($this->bob)->get(route('export.json'))->json();

    expect(array_column($alice['days'], 'date'))->toBe(['2026-10-11', '2026-10-12', '2026-10-13'])
        ->and(array_column($bob['days'], 'date'))->toBe(['2026-09-01', '2026-10-12'])
        ->and(json_encode($alice))->not->toContain('Bob')
        ->and(json_encode($bob))->not->toContain('Alice');
});

it('exports only the member\'s own spreads, with their questions and paragraphs readable', function () {
    Spread::factory()->for($this->alice)->complete()->create([
        'significator_card_id' => $this->aeon->id,
        'question' => "Alice's spread",
        'reflection' => 'Alice looked back',
    ]);
    Spread::factory()->for($this->bob)->complete()->create([
        'significator_card_id' => $this->aeon->id,
        'question' => "Bob's spread",
        'reflection' => 'Bob looked back',
    ]);

    $spreads = $this->actingAs($this->alice)->get(route('export.json'))->json('spreads');

    expect($spreads)->toHaveCount(1)
        ->and($spreads[0]['question'])->toBe("Alice's spread")
        ->and($spreads[0]['reflection'])->toBe('Alice looked back')
        ->and($spreads[0]['cards'])->toHaveCount(10)
        ->and(json_encode($spreads))->not->toContain('Bob');
});

it('keeps each member\'s spreads to themselves', function () {
    $spread = Spread::factory()->for($this->alice)->complete()->create([
        'significator_card_id' => $this->aeon->id,
        'question' => "Alice's spread",
    ]);
    $sixOfCups = Card::where('slug', 'six-of-cups')->sole();
    $firstCardId = SpreadCard::query()->withoutGlobalScope(MemberScope::class)
        ->where('spread_id', $spread->id)->where('position', 1)->value('card_id');

    expect(propsAs($this->bob, route('spreads'))['spreads'])->toBe([])
        ->and(propsAs($this->alice, route('spreads'))['spreads'])->toHaveCount(1)
        ->and(propsAs($this->alice, route('spreads'))['spreads'][0]['question'])->toBe("Alice's spread");

    $this->actingAs($this->bob);
    $this->get(route('spreads.show', $spread))->assertNotFound();
    $this->put(route('spreads.positions.update', [$spread, 1]), ['card_id' => $sixOfCups->id])->assertNotFound();
    $this->patch(route('spreads.positions.answer', [$spread, 1]), ['rings_true' => false])->assertNotFound();
    $this->patch(route('spreads.reflection.update', $spread), ['reflection' => 'Bob was here'])->assertNotFound();
    $this->delete(route('spreads.destroy', $spread))->assertNotFound();

    $this->actingAs($this->alice);
    $kept = Spread::query()->with('cards')->findOrFail($spread->id);
    expect($kept->reflection)->toBeNull()
        ->and($kept->cards)->toHaveCount(10)
        ->and($kept->cards->whereNotNull('rings_true'))->toHaveCount(0)
        ->and($kept->cards->first()->card_id)->toBe($firstCardId);
});
