<?php

namespace App\Stats;

use App\SeasonDefinition;
use App\Services\Zodiac;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Where each season begins under the three definitions in settings (spec 6.1), for the Northern Hemisphere.
 * A season runs from its opening day to the day before the next one opens.
 */
final class SeasonCalendar
{
    /**
     * The season a date falls in.
     *
     * @return array{name: string, start: CarbonImmutable, end: CarbonImmutable, label: string}
     */
    public function seasonOn(CarbonInterface $date, SeasonDefinition $definition): array
    {
        $day = $this->on($date->year, $date->month, $date->day);

        $openings = collect([$day->year - 1, $day->year, $day->year + 1])
            ->flatMap(fn (int $year): array => $this->openings($year, $definition))
            ->sortBy(fn (array $opening): string => $opening['date']->toDateString())
            ->values();

        $current = $openings->last(fn (array $opening): bool => $opening['date']->lte($day));
        $next = $openings->first(fn (array $opening): bool => $opening['date']->gt($day));

        $start = $current['date'];
        $end = $next['date']->subDay();

        return [
            'name' => $current['name'],
            'start' => $start,
            'end' => $end,
            'label' => $start->year === $end->year
                ? "{$current['name']} {$start->year}"
                : "{$current['name']} {$start->year}/".substr((string) $end->year, 2),
        ];
    }

    /**
     * The days a year's four seasons open on.
     *
     * @return list<array{date: CarbonImmutable, name: string}>
     */
    private function openings(int $year, SeasonDefinition $definition): array
    {
        return match ($definition) {
            SeasonDefinition::Meteorological => [
                ['date' => $this->on($year, 3, 1), 'name' => 'Spring'],
                ['date' => $this->on($year, 6, 1), 'name' => 'Summer'],
                ['date' => $this->on($year, 9, 1), 'name' => 'Autumn'],
                ['date' => $this->on($year, 12, 1), 'name' => 'Winter'],
            ],
            SeasonDefinition::Astronomical => [
                ['date' => $this->solarEvent($year, 3, 0), 'name' => 'Spring'],
                ['date' => $this->solarEvent($year, 6, 90), 'name' => 'Summer'],
                ['date' => $this->solarEvent($year, 9, 180), 'name' => 'Autumn'],
                ['date' => $this->solarEvent($year, 12, 270), 'name' => 'Winter'],
            ],
            SeasonDefinition::Celtic => [
                ['date' => $this->on($year, 2, 1), 'name' => 'Imbolc'],
                ['date' => $this->on($year, 5, 1), 'name' => 'Beltane'],
                ['date' => $this->on($year, 8, 1), 'name' => 'Lughnasadh'],
                ['date' => $this->on($year, 11, 1), 'name' => 'Samhain'],
            ],
        };
    }

    /**
     * The local date of an equinox or solstice, found by narrowing in on the moment the Sun reaches the target
     * longitude. The solar formula is good to about a quarter of an hour, which only matters for an event
     * that falls that close to midnight.
     */
    private function solarEvent(int $year, int $month, int $targetLongitude): CarbonImmutable
    {
        $before = CarbonImmutable::create($year, $month, 17, 0, 0, 0, 'UTC')->getTimestamp();
        $after = CarbonImmutable::create($year, $month, 27, 0, 0, 0, 'UTC')->getTimestamp();

        while ($after - $before > 1) {
            $middle = intdiv($before + $after, 2);

            if ($this->degreesPast($middle, $targetLongitude) < 0) {
                $before = $middle;
            } else {
                $after = $middle;
            }
        }

        return CarbonImmutable::createFromTimestampUTC($after)
            ->setTimezone((string) config('app.timezone'))
            ->startOfDay();
    }

    /**
     * How far the Sun is past a longitude: negative before it, positive after, wrapping at 0 Aries.
     */
    private function degreesPast(int $timestamp, int $targetLongitude): float
    {
        $longitude = Zodiac::sunLongitudeAt(CarbonImmutable::createFromTimestampUTC($timestamp));

        return fmod($longitude - $targetLongitude + 540, 360) - 180;
    }

    private function on(int $year, int $month, int $day): CarbonImmutable
    {
        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }
}
