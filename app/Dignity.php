<?php

namespace App;

/**
 * How a card's neighbours in a spread affect it by element (see ElementalDignity).
 */
enum Dignity: string
{
    case Strengthened = 'strengthened';
    case Weakened = 'weakened';
    case Mixed = 'mixed';

    /**
     * The sentence an interpretation line ends with, with :card standing for the card's name.
     */
    public function sentence(): string
    {
        return match ($this) {
            self::Strengthened => ':card is strengthened by its neighbours.',
            self::Weakened => ':card is weakened by its neighbours.',
            self::Mixed => ':card is both strengthened and weakened by its neighbours.',
        };
    }
}
