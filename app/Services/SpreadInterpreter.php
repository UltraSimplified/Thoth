<?php

namespace App\Services;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Suit;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Builds the interpretation of a completed Celtic Cross inside the app, with no outside service: a line for each
 * position, from what the position means for the day, what the card means to the member and how its neighbours
 * affect it by element; then a summary that opens from the significator, if the spread was laid on one, names
 * where the day's weight falls by suit, and says when the balance of the ten cards is one chance would rarely give
 * (see the spread-interpretation spec).
 *
 * The result is kept on the spread as it was built, so a later edit to a card note never rewrites a past reading.
 */
final class SpreadInterpreter
{
    /**
     * Six or more Majors among ten cards: chance gives this about 3.5% of the time (22 Majors in 78 cards).
     */
    public const MANY_MAJORS = 6;

    /**
     * No Majors among ten cards: chance gives this about 3.6% of the time.
     */
    public const NO_MAJORS = 0;

    /**
     * Five or more of one suit among ten cards: chance gives this about 2.1% of the time (14 cards in a suit).
     */
    public const STRONG_SUIT = 5;

    /**
     * The longest stretch of a member's card note used as a card's meaning. The card page shows the whole note.
     */
    public const MEANING_LENGTH = 280;

    /**
     * What each suit points to in the day.
     */
    private const SUIT_AREAS = [
        'wands' => 'drive and work',
        'cups' => 'feelings and people',
        'swords' => 'thoughts and friction',
        'disks' => 'body, money and practical matters',
    ];

    private const NUMBER_WORDS = ['No', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'];

    public function __construct(private readonly MemberDeck $deck) {}

    /**
     * Interpret a spread with all ten positions filled.
     *
     * @param  Card|null  $significator  the card the spread was laid on, or null for one laid without a starting card
     * @param  array<int, Card>  $cardsByPosition  the ten placed cards, keyed by position number
     * @return array{
     *     lines: list<array{position: int, label: string, card: array{id: int, slug: string, name: string}, opening: string, meaning: string|null, meaningSource: string, dignity: string|null, dignityNote: string|null}>,
     *     summary: array{opening: string|null, significator: array{id: int, slug: string, name: string}|null, leadingSuits: list<string>, lean: string|null, majors: int, balance: list<string>}
     * }
     */
    public function interpret(?Card $significator, array $cardsByPosition): array
    {
        foreach (CelticCrossPosition::cases() as $position) {
            if (! isset($cardsByPosition[$position->value])) {
                throw new InvalidArgumentException("Position {$position->value} has no card, so the spread cannot be interpreted yet.");
            }
        }

        $lines = array_map(
            fn (CelticCrossPosition $position): array => $this->line($position, $significator, $cardsByPosition),
            CelticCrossPosition::cases(),
        );

        return [
            'lines' => $lines,
            'summary' => $this->summary($significator, array_values($cardsByPosition)),
        ];
    }

    /**
     * What a card means to the signed-in member: the first paragraph of their own note on it, its lines joined and
     * cut to a length that suits one line, or the card's drafted meaning when they have written none. A paragraph
     * ends at the first blank line.
     *
     * @return array{text: string|null, source: string}
     */
    public function meaningOf(Card $card): array
    {
        $note = trim((string) $this->deck->note($card));

        if ($note === '') {
            return ['text' => $card->essence, 'source' => 'drafted'];
        }

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $note));
        $blankLine = array_search('', array_map(trim(...), $lines), true);
        $firstParagraph = Str::squish(implode(' ', $blankLine === false ? $lines : array_slice($lines, 0, $blankLine)));

        return [
            'text' => Str::limit($firstParagraph, self::MEANING_LENGTH, '…', preserveWords: true),
            'source' => 'note',
        ];
    }

    /**
     * @param  array<int, Card>  $cardsByPosition
     * @return array{position: int, label: string, card: array{id: int, slug: string, name: string}, opening: string, meaning: string|null, meaningSource: string, dignity: string|null, dignityNote: string|null}
     */
    private function line(CelticCrossPosition $position, ?Card $significator, array $cardsByPosition): array
    {
        $card = $cardsByPosition[$position->value];
        $meaning = $this->meaningOf($card);

        $neighbours = array_map(
            fn (CelticCrossPosition $neighbour): Card => $cardsByPosition[$neighbour->value],
            $position->neighbours(),
        );

        if ($significator !== null && $position->neighboursSignificator()) {
            $neighbours[] = $significator;
        }

        $dignity = ElementalDignity::of($card, $neighbours);

        return [
            'position' => $position->value,
            'label' => $position->label(),
            'card' => $this->cardSummary($card),
            'opening' => str_replace(':card', $card->name, $position->lens()),
            'meaning' => $meaning['text'],
            'meaningSource' => $meaning['source'],
            'dignity' => $dignity?->value,
            'dignityNote' => $dignity === null ? null : str_replace(':card', $card->name, $dignity->sentence()),
        ];
    }

    /**
     * The summary opens from the significator's meaning; a spread laid without one has no opening.
     *
     * @param  list<Card>  $placed
     * @return array{opening: string|null, significator: array{id: int, slug: string, name: string}|null, leadingSuits: list<string>, lean: string|null, majors: int, balance: list<string>}
     */
    private function summary(?Card $significator, array $placed): array
    {
        $opening = $significator === null
            ? null
            : trim("The day's own card is {$significator->name}. ".($this->meaningOf($significator)['text'] ?? ''));

        $majors = count(array_filter($placed, fn (Card $card): bool => $card->isMajor()));

        $suitCounts = [];
        foreach (Suit::cases() as $suit) {
            $suitCounts[$suit->value] = count(array_filter($placed, fn (Card $card): bool => $card->suit === $suit));
        }

        $most = max($suitCounts);
        $leadingSuits = $most === 0 ? [] : array_keys(array_filter($suitCounts, fn (int $count): bool => $count === $most));

        return [
            'opening' => $opening,
            'significator' => $significator === null ? null : $this->cardSummary($significator),
            'leadingSuits' => $leadingSuits,
            'lean' => $this->lean($leadingSuits, $most),
            'majors' => $majors,
            'balance' => $this->unusualBalance($majors, $suitCounts),
        ];
    }

    /**
     * Where the day's weight falls: the suit or suits holding the most of the ten cards, and what they point to.
     *
     * @param  list<string>  $leadingSuits
     */
    private function lean(array $leadingSuits, int $count): ?string
    {
        if ($leadingSuits === []) {
            return null;
        }

        $names = collect($leadingSuits)->map(fn (string $suit): string => Suit::from($suit)->label())->join(', ', ' and ');
        $areas = collect($leadingSuits)->map(fn (string $suit): string => self::SUIT_AREAS[$suit]);
        $cards = $count === 1 ? 'card' : 'cards';

        if (count($leadingSuits) === 1) {
            return "{$names} hold the most cards ({$count}), so the day leans to {$areas->first()}.";
        }

        return "{$names} hold the most cards ({$count} {$cards} each), so the day leans to "
            .$areas->map(fn (string $area, int $index): string => $index === 0 ? $area : "to {$area}")->join(', ', ', and ').'.';
    }

    /**
     * Sentences for any count of Majors or of one suit that chance gives less than one time in twenty.
     *
     * @param  array<string, int>  $suitCounts
     * @return list<string>
     */
    private function unusualBalance(int $majors, array $suitCounts): array
    {
        $rarely = 'which chance gives less than one time in twenty';
        $balance = [];

        if ($majors >= self::MANY_MAJORS) {
            $balance[] = self::NUMBER_WORDS[$majors]." of the ten cards are Major Arcana, {$rarely}: an unusually weighty day.";
        }

        if ($majors === self::NO_MAJORS) {
            $balance[] = "None of the ten cards is a Major Arcana card, {$rarely}: an unusually light day.";
        }

        foreach ($suitCounts as $suit => $count) {
            if ($count >= self::STRONG_SUIT) {
                $balance[] = self::NUMBER_WORDS[$count].' of the ten cards are '.Suit::from($suit)->label()
                    .", {$rarely}: a strong lean to ".self::SUIT_AREAS[$suit].'.';
            }
        }

        return $balance;
    }

    /**
     * @return array{id: int, slug: string, name: string}
     */
    private function cardSummary(Card $card): array
    {
        return ['id' => $card->id, 'slug' => $card->slug, 'name' => $card->name];
    }
}
