<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\ReadingCard;
use App\Models\User;
use Database\Seeders\DeckSeeder;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function drawnOn(string $date, string $slug): Day
{
    $day = Day::factory()->onDate($date)->create();
    $day->reading()->create(['card_id' => Card::where('slug', $slug)->sole()->id]);

    return $day;
}

function alsoDrawn(Day $day, string $slug, string $kind): void
{
    ReadingCard::create([
        'reading_id' => $day->reading->id,
        'card_id' => Card::where('slug', $slug)->sole()->id,
        'kind' => $kind,
        'position' => 1,
    ]);
}

/**
 * @return array<string, array<string, mixed>>
 */
function cardsOnIndex(mixed $test): array
{
    return collect($test->actingAs($test->user)->get(route('cards'))->viewData('page')['props']['cards'])
        ->keyBy('slug')
        ->all();
}

it('counts each card all time, split by the role it was drawn in', function () {
    drawnOn('2025-12-31', 'the-aeon');   // earlier years count too
    drawnOn('2026-03-14', 'the-aeon');
    drawnOn('2026-05-02', 'the-tower');

    $day = drawnOn('2026-06-01', 'the-moon');
    alsoDrawn($day, 'the-tower', 'clarifier');
    alsoDrawn($day, 'the-aeon', 'jumper');

    $cards = cardsOnIndex($this);

    expect($cards['the-aeon']['draws'])->toBe(['main' => 2, 'jumper' => 1, 'clarifier' => 0])
        ->and($cards['the-tower']['draws'])->toBe(['main' => 1, 'jumper' => 0, 'clarifier' => 1])
        ->and($cards['the-moon']['draws'])->toBe(['main' => 1, 'jumper' => 0, 'clarifier' => 0])
        ->and($cards['the-star']['draws'])->toBe(['main' => 0, 'jumper' => 0, 'clarifier' => 0]);
});

it('lists every card, including those never drawn, with zero counts', function () {
    $cards = cardsOnIndex($this);

    expect($cards)->toHaveCount(78)
        ->and(collect($cards)->every(fn (array $card): bool => $card['draws'] === ['main' => 0, 'jumper' => 0, 'clarifier' => 0]))->toBeTrue();
});

it('carries the counts wherever the cards are sent: the day page, the card page and the notes', function () {
    $day = drawnOn('2026-06-01', 'the-moon');
    $day->update(['event_note' => 'Watch for reflections.']);
    drawnOn('2026-06-02', 'the-moon');
    alsoDrawn($day, 'the-tower', 'jumper');

    $dayPage = $this->actingAs($this->user)->get(route('days.show', '2026-06-01'))->viewData('page')['props'];
    $cardPage = $this->actingAs($this->user)->get(route('cards.show', 'the-moon'))->viewData('page')['props'];
    $notes = $this->actingAs($this->user)->get(route('notes'))->viewData('page')['props'];

    expect($dayPage['day']['reading']['card']['draws']['main'])->toBe(2)
        ->and($dayPage['day']['reading']['jumpers'][0]['draws'])->toBe(['main' => 0, 'jumper' => 1, 'clarifier' => 0])
        ->and($cardPage['card']['draws']['main'])->toBe(2)
        ->and($notes['notes'][0]['card']['draws']['main'])->toBe(2);
});
