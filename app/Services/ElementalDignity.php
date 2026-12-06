<?php

namespace App\Services;

use App\Dignity;
use App\Models\Card;

/**
 * Elemental dignities, the Thoth alternative to reversed cards: a card is strengthened or weakened by the
 * elements of the cards beside it. Follows the Golden Dawn rule: Fire and Water weaken each other, as do Air
 * and Earth; every other pairing, the same element included, strengthens.
 *
 * Each card counts as the element in its element column: the suit's element for pips and courts (a court's
 * sub-element is not used), the sign's or element's for the zodiacal and elemental Majors, and none for the
 * seven planetary Majors, which neither are affected nor affect others.
 */
final class ElementalDignity
{
    /**
     * The pairs of elements that weaken each other.
     *
     * @var list<array{string, string}>
     */
    private const CONTRARY_PAIRS = [['fire', 'water'], ['air', 'earth']];

    /**
     * How a card fares among its neighbours: strengthened or weakened by whichever pairing happens more often,
     * mixed on a tie, and null when there is no pairing to count.
     *
     * @param  iterable<Card>  $neighbours
     */
    public static function of(Card $card, iterable $neighbours): ?Dignity
    {
        if ($card->element === null) {
            return null;
        }

        $friendly = 0;
        $contrary = 0;

        foreach ($neighbours as $neighbour) {
            if ($neighbour->element === null) {
                continue;
            }

            if (self::areContrary($card->element, $neighbour->element)) {
                $contrary++;
            } else {
                $friendly++;
            }
        }

        return match (true) {
            $friendly === 0 && $contrary === 0 => null,
            $friendly > $contrary => Dignity::Strengthened,
            $contrary > $friendly => Dignity::Weakened,
            default => Dignity::Mixed,
        };
    }

    /**
     * Whether two elements weaken each other.
     */
    public static function areContrary(string $first, string $second): bool
    {
        foreach (self::CONTRARY_PAIRS as $pair) {
            if ($pair === [$first, $second] || $pair === [$second, $first]) {
                return true;
            }
        }

        return false;
    }
}
