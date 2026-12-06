<?php

namespace App;

/**
 * The ten positions of the Celtic Cross in Waite's order, each read for the day. Positions 1 to 6 form the cross
 * around the significator; 7 to 10 form the staff beside it, from the bottom up.
 */
enum CelticCrossPosition: int
{
    case Heart = 1;
    case Crossing = 2;
    case Crown = 3;
    case Foundation = 4;
    case Passing = 5;
    case Coming = 6;
    case Approach = 7;
    case Surroundings = 8;
    case HopesAndFears = 9;
    case Resolution = 10;

    /**
     * What the position means for the day, as the spread page names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Heart => 'The heart of the day',
            self::Crossing => 'What helps or hinders it',
            self::Crown => 'The best it can reach',
            self::Foundation => 'What drives it underneath',
            self::Passing => 'What is passing',
            self::Coming => 'What is coming',
            self::Approach => 'How you meet it',
            self::Surroundings => 'The people and setting around you',
            self::HopesAndFears => 'Hopes and fears',
            self::Resolution => 'How it resolves',
        };
    }

    /**
     * The position's traditional name in Waite's layout, shown small beside the label.
     */
    public function waiteName(): string
    {
        return match ($this) {
            self::Heart => 'Covers',
            self::Crossing => 'Crosses',
            self::Crown => 'Crowns',
            self::Foundation => 'Beneath',
            self::Passing => 'Behind',
            self::Coming => 'Before',
            self::Approach => 'Self',
            self::Surroundings => 'House',
            self::HopesAndFears => 'Hopes and fears',
            self::Resolution => 'Outcome',
        };
    }

    /**
     * The sentence that opens the position's line in an interpretation, with :card standing for the card's name.
     */
    public function lens(): string
    {
        return match ($this) {
            self::Heart => 'At the heart of the day is :card.',
            self::Crossing => 'Helping or hindering it is :card.',
            self::Crown => 'The best the day can reach is shown by :card.',
            self::Foundation => 'Underneath, the day is driven by :card.',
            self::Passing => 'Passing out of the day is :card.',
            self::Coming => 'Coming into the day is :card.',
            self::Approach => 'You meet the day as :card.',
            self::Surroundings => 'Around you, in people and setting, is :card.',
            self::HopesAndFears => 'Your hopes and fears rest on :card.',
            self::Resolution => 'The day resolves towards :card.',
        };
    }

    /**
     * The positions that touch this one in the layout, whose elements strengthen or weaken its card. The
     * significator also touches positions 1 and 2: see neighboursSignificator().
     *
     * @return list<self>
     */
    public function neighbours(): array
    {
        return match ($this) {
            self::Heart => [self::Crossing, self::Crown, self::Foundation, self::Passing, self::Coming],
            self::Crossing => [self::Heart],
            self::Crown, self::Foundation, self::Passing, self::Coming => [self::Heart],
            self::Approach => [self::Surroundings],
            self::Surroundings => [self::Approach, self::HopesAndFears],
            self::HopesAndFears => [self::Surroundings, self::Resolution],
            self::Resolution => [self::HopesAndFears],
        };
    }

    /**
     * Whether the significator lies under this position: positions 1 and 2 are laid across it.
     */
    public function neighboursSignificator(): bool
    {
        return $this === self::Heart || $this === self::Crossing;
    }
}
