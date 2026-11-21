<?php

namespace App\Stats;

/**
 * The kinds of period the statistics can cover (spec 6.1).
 */
enum PeriodKind: string
{
    case Week = 'week';
    case Month = 'month';
    case Season = 'season';
    case Year = 'year';
    case AllTime = 'all';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Week => 'Week',
            self::Month => 'Month',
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
