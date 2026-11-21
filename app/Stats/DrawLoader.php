<?php

namespace App\Stats;

use App\Models\Day;
use App\Models\ReadingCard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Loads a period's draws in one go, for the analyses to count in PHP (spec 6.5). At one day per row this
 * stays small for years, and the same code runs on the web and on the phone.
 */
final class DrawLoader
{
    /**
     * The draws on the days of a period, oldest first, limited to the roles asked for. The main statistics
     * ask for the main card, with clarifiers as an option. Days without a reading give no draws.
     *
     * @param  list<DrawRole>  $roles
     * @return Collection<int, Draw>
     */
    public function load(Period $period, array $roles = [DrawRole::Main]): Collection
    {
        $days = Day::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->with(['reading.card', 'reading.jumpers', 'reading.clarifiers'])
            ->orderBy('date')
            ->get();

        $draws = new Collection;

        foreach ($days as $day) {
            $reading = $day->reading;

            if ($reading === null) {
                continue;
            }

            $date = CarbonImmutable::parse($day->date->toDateString())->startOfDay();

            if (in_array(DrawRole::Main, $roles, true)) {
                $draws->push(new Draw($date, $reading->card, DrawRole::Main));
            }

            if (in_array(DrawRole::Jumper, $roles, true)) {
                $draws->push(...$reading->jumpers->map(fn (ReadingCard $entry): Draw => new Draw($date, $entry->card, DrawRole::Jumper)));
            }

            if (in_array(DrawRole::Clarifier, $roles, true)) {
                $draws->push(...$reading->clarifiers->map(fn (ReadingCard $entry): Draw => new Draw($date, $entry->card, DrawRole::Clarifier)));
            }
        }

        return $draws;
    }
}
