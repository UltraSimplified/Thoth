<?php

namespace App\Stats;

/**
 * The kinds of period the statistics can cover (spec 6.1). There is no week or month: neither holds enough draws
 * to judge against the deck.
 */
enum PeriodKind: string
{
    case Season = 'season';
    case Year = 'year';
    case AllTime = 'all';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Season => 'Season',
            self::Year => 'Year',
            self::AllTime => 'All time',
            self::Custom => 'Custom',
        };
    }

    /**
     * Whether the period has a neighbour before and after it to step to.
     */
    public function isSteppable(): bool
    {
        return ! in_array($this, [self::AllTime, self::Custom], true);
    }
}
