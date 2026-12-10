<?php

use App\Http\Controllers\SpreadController;
use App\Models\Card;
use App\Models\Day;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Models\User;
use App\Services\MemberDeck;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * No request may leave the app: a spread's interpretation is built from data the app holds. Server-side
 * rendering is turned off, because while the Vite dev server runs Inertia would send each page to it.
 */
beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    Http::preventStrayRequests();
    $this->seed(DeckSeeder::class);
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-06 09:00', 'Europe/London'));
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

afterEach(fn () => Carbon::setTestNow());

function cardIdFor(string $slug): int
{
    return Card::where('slug', $slug)->sole()->id;
}

/**
 * Log a main card for a date through the morning form, as the member would on Today.
 */
function logDailyCard(string $slug, string $date = '2026-12-06'): void
{
    test()->put(route('days.update', $date), [
        'card_id' => cardIdFor($slug),
        'event_note' => null,
        'question' => null,
        'interpretation_notes' => null,
        'jumper_ids' => [],
        'clarifier_ids' => [],
    ])->assertRedirect();
}

/**
 * Start a spread through "New reading" and return it.
 */
function startSpread(?string $question = null): Spread
{
    test()->post(route('spreads.store'), ['question' => $question])->assertRedirect();

    return Spread::query()->latest('id')->firstOrFail();
}

/**
 * The ten cards most tests lay, in position order. None is Five of Wands, the day's card.
 */
const TEN_CARDS = [
    'six-of-cups', 'the-tower', 'two-of-swords', 'three-of-swords', 'queen-of-cups',
    'the-lovers', 'ace-of-disks', 'knight-of-wands', 'the-sun', 'nine-of-cups',
];

/**
 * Place cards in positions 1 onwards, one request each, as the member would.
 *
 * @param  list<string>  $slugs
 */
function layTen(Spread $spread, array $slugs = TEN_CARDS): void
{
    foreach ($slugs as $index => $slug) {
        test()->put(route('spreads.positions.update', [$spread, $index + 1]), ['card_id' => cardIdFor($slug)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('spreads.show', $spread));
    }
}

it('starts a spread for today on today\'s card, with the first position ready', function () {
    logDailyCard('five-of-wands');

    $response = $this->post(route('spreads.store'), ['question' => null]);
    $spread = Spread::query()->sole();

    $response->assertRedirect(route('spreads.show', $spread));
    expect($spread->date->toDateString())->toBe('2026-12-06')
        ->and($spread->significator->slug)->toBe('five-of-wands')
        ->and($spread->question)->toBeNull();

    $this->get(route('spreads.show', $spread))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('SpreadShow')
            ->where('spread.significator.slug', 'five-of-wands')
            ->where('spread.nextPosition', 1)
            ->where('spread.complete', false)
            ->where('spread.interpretation', null)
            ->where('spread.dayUrl', route('days.show', '2026-12-06'))
            ->has('spread.positions', 10)
            ->where('spread.positions.0.label', 'The heart of the day')
            ->where('spread.positions.9.label', 'How it resolves')
            ->where('spread.positions.0.card', null)
            ->has('cards', 78)
        );
});

it('lets a second spread be laid on the same day', function () {
    logDailyCard('five-of-wands');
    startSpread();
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-06 15:30', 'Europe/London'));
    startSpread();

    expect(Spread::query()->where('date', '2026-12-06')->count())->toBe(2);

    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Spreads')
            ->has('spreads', 2)
            ->where('spreads.0.date', '2026-12-06')
            ->where('spreads.0.startedAt', '15:30')
            ->where('spreads.1.date', '2026-12-06')
            ->where('spreads.1.startedAt', '09:00')
        );
});

it('keeps the significator it was started with when the daily card changes', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();

    logDailyCard('the-tower');

    expect($spread->fresh()->significator->slug)->toBe('five-of-wands');
});

it('sends the member to Today to log the card first when there is none', function () {
    $this->post(route('spreads.store'), ['question' => 'What does today ask of me?'])
        ->assertRedirect(route('today'))
        ->assertInertiaFlash('notice', SpreadController::NO_DAILY_CARD);

    expect(Spread::query()->count())->toBe(0);
});

it('starts no spread on a note-only day', function () {
    $this->put(route('days.update', '2026-12-06'), [
        'card_id' => null,
        'event_note' => 'Dentist at four',
        'question' => null,
        'interpretation_notes' => null,
        'jumper_ids' => [],
        'clarifier_ids' => [],
    ])->assertRedirect();

    $this->post(route('spreads.store'))
        ->assertRedirect(route('today'))
        ->assertInertiaFlash('notice', SpreadController::NO_DAILY_CARD);

    expect(Spread::query()->count())->toBe(0);
});

it('shows the question on the spread and in the list', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread('What does today ask of me?');

    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page->where('spread.question', 'What does today ask of me?'));
    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page->where('spreads.0.question', 'What does today ask of me?'));
});

it('refuses a question longer than 255 characters', function () {
    logDailyCard('five-of-wands');

    $this->post(route('spreads.store'), ['question' => str_repeat('a', 256)])
        ->assertSessionHasErrors('question');

    expect(Spread::query()->count())->toBe(0);
});

it('keeps the day a spread was started when its last card is placed after midnight', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-06 23:55', 'Europe/London'));
    logDailyCard('five-of-wands');
    $spread = startSpread();

    $this->travelTo(CarbonImmutable::parse('2026-12-07 00:10', 'Europe/London'));
    layTen($spread);

    $spread->refresh();
    expect($spread->isComplete())->toBeTrue()
        ->and($spread->date->toDateString())->toBe('2026-12-06');
});

it('fills the lit position with the card picked and lights the next', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();

    $this->put(route('spreads.positions.update', [$spread, 1]), ['card_id' => cardIdFor('six-of-cups')])
        ->assertRedirect(route('spreads.show', $spread));

    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spread.positions.0.card.slug', 'six-of-cups')
            ->where('spread.nextPosition', 2)
            ->where('spread.complete', false)
            ->where('spread.interpretation', null)
        );
});

it('completes the spread and shows its interpretation when the tenth card is placed', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();

    layTen($spread);

    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spread.complete', true)
            ->where('spread.nextPosition', null)
            ->has('spread.interpretation.lines', 10)
            ->where('spread.interpretation.lines.9.card.slug', 'nine-of-cups')
            ->where('spread.interpretation.summary.significator.slug', 'five-of-wands')
        );
});

it('refuses to place the significator', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();

    $this->put(route('spreads.positions.update', [$spread, 1]), ['card_id' => cardIdFor('five-of-wands')])
        ->assertSessionHasErrors(['card_id' => 'That is the card this spread is laid on. Choose another card.']);

    expect($spread->cards()->count())->toBe(0);
});

it('refuses to place a card already in the spread', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread, array_slice(TEN_CARDS, 0, 4));

    $this->put(route('spreads.positions.update', [$spread, 5]), ['card_id' => cardIdFor('two-of-swords')])
        ->assertSessionHasErrors(['card_id' => 'That card is already in position 3. Choose another card.']);

    expect($spread->cards()->where('position', 5)->exists())->toBeFalse();
});

it('refuses a position outside the ten', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();

    $this->put("/spreads/{$spread->id}/positions/11", ['card_id' => cardIdFor('six-of-cups')])->assertNotFound();
    $this->put("/spreads/{$spread->id}/positions/0", ['card_id' => cardIdFor('six-of-cups')])->assertNotFound();
});

it('changes a placed card, clearing only that position\'s answer and rebuilding the interpretation', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread);
    $this->patch(route('spreads.positions.answer', [$spread, 4]), ['rings_true' => true])->assertSessionHasNoErrors();
    $this->patch(route('spreads.positions.answer', [$spread, 6]), ['rings_true' => true])->assertSessionHasNoErrors();

    $this->put(route('spreads.positions.update', [$spread, 4]), ['card_id' => cardIdFor('four-of-swords')])
        ->assertSessionHasNoErrors();

    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spread.positions.3.card.slug', 'four-of-swords')
            ->where('spread.positions.3.ringsTrue', null)
            ->where('spread.positions.5.ringsTrue', true)
            ->where('spread.interpretation.lines.3.card.slug', 'four-of-swords')
            ->where('spread.interpretation.lines.3.opening', 'Underneath, the day is driven by Four of Swords.')
        );
});

it('keeps the interpretation as shown when a card note is edited afterwards', function () {
    logDailyCard('five-of-wands');
    app(MemberDeck::class)->saveNote(Card::where('slug', 'the-tower')->sole(), 'clearing what no longer holds');
    $spread = startSpread();
    layTen($spread);

    app(MemberDeck::class)->saveNote(Card::where('slug', 'the-tower')->sole(), 'a lightning strike of insight');

    expect($spread->fresh()->interpretation['lines'][1]['meaning'])->toBe('clearing what no longer holds');

    $this->put(route('spreads.positions.update', [$spread, 3]), ['card_id' => cardIdFor('four-of-swords')]);

    expect($spread->fresh()->interpretation['lines'][1]['meaning'])->toBe('a lightning strike of insight');
});

it('saves a rings-true answer at once and lets it be cleared', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread);

    $this->patch(route('spreads.positions.answer', [$spread, 2]), ['rings_true' => false])
        ->assertRedirect(route('spreads.show', $spread));
    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page->where('spread.positions.1.ringsTrue', false));

    $this->patch(route('spreads.positions.answer', [$spread, 2]), ['rings_true' => null])->assertSessionHasNoErrors();
    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page->where('spread.positions.1.ringsTrue', null));
});

it('takes no answers or paragraph until the spread is complete', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread, array_slice(TEN_CARDS, 0, 3));

    $this->patch(route('spreads.positions.answer', [$spread, 2]), ['rings_true' => true])
        ->assertSessionHasErrors('rings_true');
    $this->patch(route('spreads.reflection.update', $spread), ['reflection' => 'Too soon to say.'])
        ->assertSessionHasErrors('reflection');

    $spread->refresh();
    expect(SpreadCard::query()->where('spread_id', $spread->id)->whereNotNull('rings_true')->count())->toBe(0)
        ->and($spread->reflection)->toBeNull();
});

it('saves the paragraph exactly as written, and lets it be cleared', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread);
    $paragraph = "The Tower was the dentist.\nThe Sun was the walk home — ✶";

    $this->patch(route('spreads.reflection.update', $spread), ['reflection' => $paragraph])
        ->assertRedirect(route('spreads.show', $spread));
    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page->where('spread.reflection', $paragraph));

    $this->patch(route('spreads.reflection.update', $spread), ['reflection' => str_repeat('a', 5001)])
        ->assertSessionHasErrors('reflection');
    $this->patch(route('spreads.reflection.update', $spread), ['reflection' => ''])->assertSessionHasNoErrors();

    expect($spread->fresh()->reflection)->toBeNull();
});

it('marks an unfinished spread in the list and lights its first empty position', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread, array_slice(TEN_CARDS, 0, 4));

    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spreads.0.complete', false)
            ->where('spreads.0.placed', 4)
        );
    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spread.positions.3.card.slug', 'three-of-swords')
            ->where('spread.nextPosition', 5)
        );
});

it('deletes a spread and leaves the day and its reading as they were', function () {
    logDailyCard('five-of-wands');
    $spread = startSpread();
    layTen($spread);

    $this->delete(route('spreads.destroy', $spread))->assertRedirect(route('spreads'));

    expect(Spread::query()->count())->toBe(0)
        ->and(SpreadCard::query()->count())->toBe(0)
        ->and(Day::query()->where('date', '2026-12-06')->sole()->reading->card->slug)->toBe('five-of-wands');
    $this->get(route('spreads'))->assertInertia(fn (Assert $page) => $page->has('spreads', 0));
    $this->get(route('today'))->assertInertia(fn (Assert $page) => $page
        ->has('spreads', 0)
        ->where('day.reading.card.slug', 'five-of-wands')
    );
});

it('lays, shows and lists a spread with no starting card, showing its first card in the list', function () {
    $spread = Spread::factory()
        ->withoutStartingCard()
        ->startedAt(CarbonImmutable::parse('2026-01-11 23:00', 'Europe/London'))
        ->create(['question' => 'How will my life change?']);

    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page->where('spreads.0.firstCard', null));

    layTen($spread);

    $this->get(route('spreads.show', $spread))
        ->assertInertia(fn (Assert $page) => $page
            ->component('SpreadShow')
            ->where('spread.significator', null)
            ->where('spread.complete', true)
            ->has('spread.interpretation.lines', 10)
            ->where('spread.interpretation.summary.opening', null)
            ->where('spread.interpretation.summary.significator', null)
        );

    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spreads.0.significator', null)
            ->where('spreads.0.firstCard.name', 'Six of Cups')
        );

    $this->get(route('days.show', '2026-01-11'))
        ->assertInertia(fn (Assert $page) => $page->where('spreads.0.significatorName', null));
});

it('lists spreads newest first with their date, question and significator', function () {
    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page->component('Spreads')->has('spreads', 0));

    foreach (['2026-11-20 08:00' => 'the-tower', '2026-12-01 21:30' => 'six-of-cups', '2026-11-25 07:45' => 'the-sun'] as $startedAt => $slug) {
        Spread::factory()->startedAt(CarbonImmutable::parse($startedAt, 'Europe/London'))->create([
            'significator_card_id' => cardIdFor($slug),
            'question' => "On {$slug}",
        ]);
    }

    $this->get(route('spreads'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Spreads')
            ->has('spreads', 3)
            ->where('spreads.0.date', '2026-12-01')
            ->where('spreads.0.dateLabel', 'Tue 1 Dec 2026')
            ->where('spreads.0.question', 'On six-of-cups')
            ->where('spreads.0.significator.name', 'Six of Cups')
            ->where('spreads.1.date', '2026-11-25')
            ->where('spreads.2.date', '2026-11-20')
            ->where('spreads.2.significator.name', 'The Tower')
        );
});
