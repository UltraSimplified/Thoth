<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;

/**
 * The Moon's place and phase, with the Sun's from Zodiac, by low-precision formulae. The Moon's longitude is
 * good to about 0.3 degrees, which is under an hour of its motion: plenty for a phase, a sign and the day of the
 * next new or full moon, but not for timing an eclipse.
 */
final class Sky
{
    /**
     * The mean length of a lunation, new moon to new moon, in days.
     */
    public const SYNODIC_MONTH = 29.530588861;

    /**
     * The eight phases, each covering 45 degrees of elongation and centred on 0, 45, 90 and so on.
     *
     * @var list<array{key: string, name: string}>
     */
    private const PHASES = [
        ['key' => 'new_moon', 'name' => 'New Moon'],
        ['key' => 'waxing_crescent', 'name' => 'Waxing Crescent'],
        ['key' => 'first_quarter', 'name' => 'First Quarter'],
        ['key' => 'waxing_gibbous', 'name' => 'Waxing Gibbous'],
        ['key' => 'full_moon', 'name' => 'Full Moon'],
        ['key' => 'waning_gibbous', 'name' => 'Waning Gibbous'],
        ['key' => 'last_quarter', 'name' => 'Last Quarter'],
        ['key' => 'waning_crescent', 'name' => 'Waning Crescent'],
    ];

    /**
     * How far the sky has been through the steps of the search for the next crossing, in hours.
     */
    private const SEARCH_STEP_HOURS = 3;

    private const SEARCH_LIMIT_DAYS = 40;

    /**
     * The Moon's ecliptic longitude, from the low-precision series in the Astronomical Almanac.
     */
    public static function moonLongitudeAt(CarbonInterface $instant): float
    {
        $centuries = ($instant->getTimestamp() / 86400 + 2440587.5 - 2451545.0) / 36525;

        return self::normalise(
            218.32 + 481267.881 * $centuries
            + 6.29 * sin(deg2rad(135.0 + 477198.87 * $centuries))
            - 1.27 * sin(deg2rad(259.3 - 413335.36 * $centuries))
            + 0.66 * sin(deg2rad(235.7 + 890534.22 * $centuries))
            + 0.21 * sin(deg2rad(269.9 + 954397.74 * $centuries))
            - 0.19 * sin(deg2rad(357.5 + 35999.05 * $centuries))
            - 0.11 * sin(deg2rad(186.5 + 966404.0 * $centuries)),
        );
    }

    /**
     * How many degrees the Moon is ahead of the Sun along the ecliptic: 0 at the new moon, 90 at first quarter,
     * 180 at the full moon, 270 at last quarter.
     */
    public static function elongationAt(CarbonInterface $instant): float
    {
        return self::normalise(self::moonLongitudeAt($instant) - Zodiac::sunLongitudeAt($instant));
    }

    /**
     * The share of the Moon's disc that is lit, from 0 to 1.
     */
    public static function illuminationAt(CarbonInterface $instant): float
    {
        return (1 - cos(deg2rad(self::elongationAt($instant)))) / 2;
    }

    /**
     * The phase an elongation falls in.
     *
     * @return array{key: string, name: string, waxing: bool}
     */
    public static function phaseFor(float $elongation): array
    {
        $elongation = self::normalise($elongation);
        $index = (int) floor(self::normalise($elongation + 22.5) / 45);

        return self::PHASES[$index] + ['waxing' => $elongation < 180];
    }

    /**
     * How many days into the lunation the Moon is, on the mean rate.
     */
    public static function ageFor(float $elongation): float
    {
        return self::normalise($elongation) / 360 * self::SYNODIC_MONTH;
    }

    /**
     * The next moment after the given one when the Moon is the target number of degrees ahead of the Sun:
     * 0 for the new moon, 180 for the full moon.
     */
    public static function nextElongation(CarbonInterface $from, float $target): CarbonImmutable
    {
        return self::nextCrossing(
            fn (CarbonInterface $instant): float => self::normalise(self::elongationAt($instant) - $target + 180) - 180,
            $from,
        );
    }

    /**
     * The next moment after the given one when the Sun enters the sign that follows the one it is in.
     */
    public static function nextSunSignEntry(CarbonInterface $from): CarbonImmutable
    {
        $target = (floor(Zodiac::sunLongitudeAt($from) / 30) + 1) * 30;

        return self::nextCrossing(
            fn (CarbonInterface $instant): float => self::normalise(Zodiac::sunLongitudeAt($instant) - $target + 180) - 180,
            $from,
        );
    }

    /**
     * Steps forward until a signed difference (negative before the event, positive after, wrapping at 180)
     * changes from negative to positive, then narrows in on the moment.
     *
     * @param  Closure(CarbonInterface): float  $difference
     */
    private static function nextCrossing(Closure $difference, CarbonInterface $from): CarbonImmutable
    {
        $step = self::SEARCH_STEP_HOURS * 3600;
        $before = $from->getTimestamp();
        $previous = $difference($from);
        $steps = (int) (self::SEARCH_LIMIT_DAYS * 86400 / $step);

        for ($i = 0; $i < $steps; $i++) {
            $after = $before + $step;
            $current = $difference(CarbonImmutable::createFromTimestampUTC($after));

            if ($previous < 0 && $current >= 0) {
                while ($after - $before > 1) {
                    $middle = intdiv($before + $after, 2);

                    if ($difference(CarbonImmutable::createFromTimestampUTC($middle)) < 0) {
                        $before = $middle;
                    } else {
                        $after = $middle;
                    }
                }

                return CarbonImmutable::createFromTimestampUTC($after);
            }

            $before = $after;
            $previous = $current;
        }

        throw new \RuntimeException('No crossing found within '.self::SEARCH_LIMIT_DAYS.' days.');
    }

    private static function normalise(float $degrees): float
    {
        return fmod(fmod($degrees, 360) + 360, 360);
    }
}
