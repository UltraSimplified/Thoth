<?php

use App\Dignity;
use App\Models\Card;
use App\Models\User;
use App\Services\ElementalDignity;
use App\Services\MemberDeck;
use App\Services\SpreadInterpreter;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->seed(DeckSeeder::class);
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

function deckCard(string $slug): Card
{
    return Card::where('slug', $slug)->sole();
}

/**
 * Ten cards by slug, keyed by position 1 to 10.
 *
 * @param  list<string>  $slugs
 * @return array<int, Card>
 */
function laidOut(array $slugs): array
{
    return array_combine(range(1, 10), array_map(deckCard(...), $slugs));
}

/**
 * The interpretation of a spread on the given significator.
 *
 * @param  list<string>  $slugs
 * @return array<string, mixed>
 */
function interpreted(string $significator, array $slugs): array
{
    return app(SpreadInterpreter::class)->interpret(deckCard($significator), laidOut($slugs));
}

/**
 * An ordinary spread: three Majors and no suit with more than three cards.
 */
const ORDINARY_SPREAD = [
    'six-of-cups', 'five-of-wands', 'the-tower', 'two-of-swords', 'queen-of-cups',
    'the-lovers', 'ace-of-disks', 'three-of-swords', 'the-sun', 'knight-of-wands',
];

it('gives one line per position, in position order, each with what the position means and the card\'s meaning', function () {
    $lines = interpreted('the-aeon', ORDINARY_SPREAD)['lines'];

    expect($lines)->toHaveCount(10)
        ->and(array_column($lines, 'position'))->toBe(range(1, 10))
        ->and($lines[1]['label'])->toBe('What helps or hinders it')
        ->and($lines[1]['card']['name'])->toBe('Five of Wands')
        ->and($lines[1]['opening'])->toBe('Helping or hindering it is Five of Wands.')
        ->and($lines[1]['meaning'])->toBe(deckCard('five-of-wands')->essence);
});

it('uses the member\'s own note on a card', function () {
    app(MemberDeck::class)->saveNote(deckCard('the-tower'), 'clearing what no longer holds');

    $towerLine = interpreted('the-aeon', ORDINARY_SPREAD)['lines'][2];

    expect($towerLine['card']['name'])->toBe('The Tower')
        ->and($towerLine['meaning'])->toBe('clearing what no longer holds')
        ->and($towerLine['meaningSource'])->toBe('note');
});

it('uses the drafted meaning for a card the member has no note on', function () {
    $sixOfCupsLine = interpreted('the-aeon', ORDINARY_SPREAD)['lines'][0];

    expect($sixOfCupsLine['meaning'])->toBe(deckCard('six-of-cups')->essence)
        ->and($sixOfCupsLine['meaningSource'])->toBe('drafted');
});

it('never uses another member\'s note', function () {
    $this->actingAs(User::factory()->create());
    app(MemberDeck::class)->saveNote(deckCard('six-of-cups'), "Bob's own reading of the Six");

    $this->actingAs($this->member);
    $sixOfCupsLine = interpreted('the-aeon', ORDINARY_SPREAD)['lines'][0];

    expect($sixOfCupsLine['meaning'])->toBe(deckCard('six-of-cups')->essence)
        ->and($sixOfCupsLine['meaningSource'])->toBe('drafted');
});

it('uses only the first paragraph of a long note, cut at a word', function () {
    $firstParagraph = str_repeat('Renewal after a long winter, ', 15).'and more besides.';
    app(MemberDeck::class)->saveNote(deckCard('the-tower'), "{$firstParagraph}\n\nA second paragraph about something else.");

    $meaning = interpreted('the-aeon', ORDINARY_SPREAD)['lines'][2]['meaning'];

    expect(mb_strlen($meaning))->toBeLessThanOrEqual(SpreadInterpreter::MEANING_LENGTH + 1)
        ->and($meaning)->toEndWith('…')
        ->and($meaning)->not->toContain('second paragraph')
        ->and(str_starts_with($firstParagraph, rtrim(mb_substr($meaning, 0, -1))))->toBeTrue()
        ->and(mb_substr($firstParagraph, mb_strlen($meaning) - 1, 1))->toBeIn([' ', ',']);
});

it('joins the lines of the first paragraph, ending it at a blank line, with the line breaks a browser sends', function () {
    app(MemberDeck::class)->saveNote(deckCard('the-tower'), "Sudden clearing.\r\nWhat was false falls.\r\n  \r\nMore on this later.");

    expect(interpreted('the-aeon', ORDINARY_SPREAD)['lines'][2]['meaning'])->toBe('Sudden clearing. What was false falls.');
});

it('uses the whole of a short note written over several lines', function () {
    app(MemberDeck::class)->saveNote(deckCard('the-tower'), "Sudden clearing.\nWhat was false falls.");

    expect(interpreted('the-aeon', ORDINARY_SPREAD)['lines'][2]['meaning'])->toBe('Sudden clearing. What was false falls.');
});

it('says Five of Wands is weakened between the Six and the Queen of Cups', function () {
    $slugs = ORDINARY_SPREAD;
    $slugs[0] = 'queen-of-cups';
    $slugs[4] = 'two-of-disks';

    $line = interpreted('six-of-cups', $slugs)['lines'][1];

    expect($line['card']['name'])->toBe('Five of Wands')
        ->and($line['dignity'])->toBe(Dignity::Weakened->value)
        ->and($line['dignityNote'])->toBe('Five of Wands is weakened by its neighbours.');
});

it('says Five of Wands is strengthened between Two of Swords and The Lovers in the staff', function () {
    $slugs = [
        'six-of-cups', 'queen-of-cups', 'the-tower', 'three-of-swords', 'ace-of-disks',
        'the-sun', 'two-of-swords', 'five-of-wands', 'the-lovers', 'knight-of-wands',
    ];

    $line = interpreted('the-aeon', $slugs)['lines'][7];

    expect($line['card']['name'])->toBe('Five of Wands')
        ->and($line['dignity'])->toBe(Dignity::Strengthened->value)
        ->and($line['dignityNote'])->toBe('Five of Wands is strengthened by its neighbours.');
});

it('says nothing of a planetary Major\'s dignity, and lets it change no other card\'s', function () {
    $slugs = ORDINARY_SPREAD;
    $slugs[3] = 'the-tower';
    $slugs[2] = 'two-of-disks';

    $lines = interpreted('two-of-wands', $slugs)['lines'];
    $cards = laidOut($slugs);
    $firstWithoutTheTower = ElementalDignity::of($cards[1], [$cards[2], $cards[3], $cards[5], $cards[6], deckCard('two-of-wands')]);

    expect($lines[3]['card']['name'])->toBe('The Tower')
        ->and($lines[3]['dignity'])->toBeNull()
        ->and($lines[3]['dignityNote'])->toBeNull()
        ->and($lines[0]['dignity'])->toBe($firstWithoutTheTower?->value);
});

it('opens the summary from the significator and names the suit that leads', function () {
    $summary = interpreted('five-of-wands', [
        'ace-of-cups', 'two-of-cups', 'three-of-cups', 'four-of-cups', 'two-of-wands',
        'three-of-wands', 'two-of-swords', 'two-of-disks', 'the-tower', 'the-sun',
    ])['summary'];

    expect($summary['opening'])->toStartWith("The day's own card is Five of Wands.")
        ->and($summary['opening'])->toContain(deckCard('five-of-wands')->essence)
        ->and($summary['leadingSuits'])->toBe(['cups'])
        ->and($summary['lean'])->toBe('Cups hold the most cards (4), so the day leans to feelings and people.');
});

it('reads a spread laid without a starting card from the ten cards alone', function () {
    $alone = app(SpreadInterpreter::class)->interpret(null, laidOut(ORDINARY_SPREAD));
    $onTwoOfWands = interpreted('two-of-wands', ORDINARY_SPREAD);

    expect($alone['summary']['opening'])->toBeNull()
        ->and($alone['summary']['significator'])->toBeNull()
        ->and($alone['summary']['lean'])->toBe($onTwoOfWands['summary']['lean'])
        ->and($onTwoOfWands['lines'][1]['dignity'])->toBe(Dignity::Mixed->value)
        ->and($alone['lines'][1]['dignity'])->toBe(Dignity::Weakened->value)
        ->and($alone['lines'][1]['dignityNote'])->toBe('Five of Wands is weakened by its neighbours.');
});

it('names every suit that shares the lead', function () {
    $summary = interpreted('the-aeon', [
        'two-of-swords', 'three-of-swords', 'four-of-swords', 'two-of-disks', 'three-of-disks',
        'four-of-disks', 'two-of-wands', 'three-of-wands', 'two-of-cups', 'three-of-cups',
    ])['summary'];

    expect($summary['leadingSuits'])->toBe(['swords', 'disks'])
        ->and($summary['lean'])->toBe('Swords and Disks hold the most cards (3 cards each), so the day leans to thoughts and friction, and to body, money and practical matters.');
});

it('calls six Majors an unusually weighty day', function () {
    $summary = interpreted('two-of-cups', [
        'the-fool', 'the-magus', 'the-priestess', 'the-empress', 'the-emperor',
        'the-hierophant', 'two-of-wands', 'three-of-cups', 'four-of-swords', 'five-of-disks',
    ])['summary'];

    expect($summary['majors'])->toBe(6)
        ->and($summary['balance'])->toBe(['Six of the ten cards are Major Arcana, which chance gives less than one time in twenty: an unusually weighty day.']);
});

it('calls a spread without Majors an unusually light day', function () {
    $summary = interpreted('the-aeon', [
        'two-of-wands', 'three-of-wands', 'two-of-cups', 'three-of-cups', 'four-of-cups',
        'two-of-swords', 'three-of-swords', 'two-of-disks', 'three-of-disks', 'four-of-disks',
    ])['summary'];

    expect($summary['majors'])->toBe(0)
        ->and($summary['balance'])->toBe(['None of the ten cards is a Major Arcana card, which chance gives less than one time in twenty: an unusually light day.']);
});

it('names a strong lean when five cards share a suit', function () {
    $summary = interpreted('the-aeon', [
        'two-of-swords', 'three-of-swords', 'four-of-swords', 'five-of-swords', 'six-of-swords',
        'the-tower', 'the-sun', 'two-of-wands', 'two-of-cups', 'two-of-disks',
    ])['summary'];

    expect($summary['balance'])->toBe(['Five of the ten cards are Swords, which chance gives less than one time in twenty: a strong lean to thoughts and friction.']);
});

it('names no unusual balance for an ordinary spread', function () {
    $summary = interpreted('the-aeon', ORDINARY_SPREAD)['summary'];

    expect($summary['majors'])->toBe(3)
        ->and($summary['balance'])->toBe([]);
});

it('refuses to interpret a spread with an empty position', function () {
    $cards = laidOut(ORDINARY_SPREAD);
    unset($cards[10]);

    app(SpreadInterpreter::class)->interpret(deckCard('the-aeon'), $cards);
})->throws(InvalidArgumentException::class);

/**
 * The chance that ten cards drawn at random hold at least $count of a group of $inGroup cards. Binomial, as if
 * each card were drawn from a full deck of $deckSize, which is how the thresholds were first worked out.
 */
function chanceOfAtLeast(int $count, int $inGroup, int $deckSize, int $draws = 10): float
{
    $share = $inGroup / $deckSize;
    $chance = 0.0;

    for ($k = $count; $k <= $draws; $k++) {
        $chance += binomialCoefficient($draws, $k) * $share ** $k * (1 - $share) ** ($draws - $k);
    }

    return $chance;
}

/**
 * The same chance for ten different cards from the deck with the significator taken out, which is how a spread
 * is actually laid.
 */
function chanceOfAtLeastWithoutReplacement(int $count, int $inGroup, int $deckSize, int $draws = 10): float
{
    $chance = 0.0;

    for ($k = $count; $k <= min($draws, $inGroup); $k++) {
        $chance += binomialCoefficient($inGroup, $k) * binomialCoefficient($deckSize - $inGroup, $draws - $k);
    }

    return $chance / binomialCoefficient($deckSize, $draws);
}

function binomialCoefficient(int $n, int $k): float
{
    $result = 1.0;

    for ($i = 1; $i <= $k; $i++) {
        $result *= ($n - $k + $i) / $i;
    }

    return $result;
}

it('keeps each unusual-balance threshold at the first count chance gives less than one time in twenty', function () {
    $deckSize = Card::count();
    $majors = Card::where('arcana', 'major')->count();
    $suit = Card::where('suit', 'swords')->count();

    expect($deckSize)->toBe(78)->and($majors)->toBe(22)->and($suit)->toBe(14);

    $chances = [
        'binomial' => fn (int $count, int $inGroup): float => chanceOfAtLeast($count, $inGroup, $deckSize),
        'significator a Major or of the suit' => fn (int $count, int $inGroup): float => chanceOfAtLeastWithoutReplacement($count, $inGroup - 1, $deckSize - 1),
        'significator elsewhere' => fn (int $count, int $inGroup): float => chanceOfAtLeastWithoutReplacement($count, $inGroup, $deckSize - 1),
    ];

    foreach ($chances as $model => $atLeast) {
        $noMajors = 1 - $atLeast(SpreadInterpreter::NO_MAJORS + 1, $majors);
        $atMostOneMajor = 1 - $atLeast(SpreadInterpreter::NO_MAJORS + 2, $majors);

        expect($atLeast(SpreadInterpreter::MANY_MAJORS, $majors))->toBeLessThan(0.05, "{$model}: many Majors")
            ->and($atLeast(SpreadInterpreter::MANY_MAJORS - 1, $majors))->toBeGreaterThanOrEqual(0.05, "{$model}: one Major fewer")
            ->and($noMajors)->toBeLessThan(0.05, "{$model}: no Majors")
            ->and($atMostOneMajor)->toBeGreaterThanOrEqual(0.05, "{$model}: at most one Major")
            ->and($atLeast(SpreadInterpreter::STRONG_SUIT, $suit))->toBeLessThan(0.05, "{$model}: a strong suit")
            ->and($atLeast(SpreadInterpreter::STRONG_SUIT - 1, $suit))->toBeGreaterThanOrEqual(0.05, "{$model}: one card fewer of the suit");
    }

    expect(chanceOfAtLeast(SpreadInterpreter::MANY_MAJORS, $majors, $deckSize))->toEqualWithDelta(0.035, 0.001)
        ->and(1 - chanceOfAtLeast(1, $majors, $deckSize))->toEqualWithDelta(0.036, 0.001)
        ->and(chanceOfAtLeast(SpreadInterpreter::STRONG_SUIT, $suit, $deckSize))->toEqualWithDelta(0.021, 0.001);
});
