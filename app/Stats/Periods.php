<?php

namespace App\Stats;

use App\Models\Day;
use App\Services\AppSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Turns a kind of period and a date into the run of days it covers, and steps to the periods either side.
 * Seasons follow the definition chosen in settings.
 */
final class Periods
{
    private const CUSTOM_DEFAULT_DAYS = 30;

    public function __construct(
        private readonly AppSettings $settings,
        private readonly SeasonCalendar $seasons,
    ) {}

    /**
     * The period of the given kind that contains the anchor date. A custom period runs from `from` to `to`.
     */
    public function resolve(PeriodKind $kind, CarbonImmutable $anchor, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Period
    {
        $anchor = $anchor->startOfDay();

        return match ($kind) {
            PeriodKind::Week => $this->week($anchor),
            PeriodKind::Month => $this->month($anchor),
            PeriodKind::Season => $this->season($anchor),
            PeriodKind::Year => $this->year($anchor),
            PeriodKind::AllTime => $this->allTime($anchor),
            PeriodKind::Custom => $this->custom(
                $from ?? $anchor->subDays(self::CUSTOM_DEFAULT_DAYS - 1),
                $to ?? $anchor,
            ),
        };
    }

    /**
     * The period of the same kind just before this one, or null for all time, which has no before.
     * A custom period steps back by its own length.
     */
    public function previous(Period $period): ?Period
    {
        return match ($period->kind) {
            PeriodKind::Week => $this->week($period->start->subWeek()),
            PeriodKind::Month => $this->month($period->start->subMonthNoOverflow()),
            PeriodKind::Season => $this->season($period->start->subDay()),
            PeriodKind::Year => $this->year($period->start->subYear()),
            PeriodKind::AllTime => null,
            PeriodKind::Custom => $this->custom(
                $period->start->subDays($period->dayCount()),
                $period->start->subDay(),
            ),
        };
    }

    /**
     * The period of the same kind just after this one, or null for all time and custom periods.
     */
    public function next(Period $period): ?Period
    {
        return match ($period->kind) {
            PeriodKind::Week => $this->week($period->start->addWeek()),
            PeriodKind::Month => $this->month($period->start->addMonthNoOverflow()),
            PeriodKind::Season => $this->season($period->end->addDay()),
            PeriodKind::Year => $this->year($period->start->addYear()),
            PeriodKind::AllTime, PeriodKind::Custom => null,
        };
    }

    /**
     * The season a date is in, under the definition chosen in settings.
     */
    public function seasonLabelOn(CarbonInterface $date): string
    {
        return $this->seasons->seasonOn($date, $this->settings->seasonDefinition())['label'];
    }

    private function week(CarbonImmutable $anchor): Period
    {
        $start = $anchor->startOfWeek(CarbonInterface::MONDAY);
        $end = $start->addDays(6);

        $dates = $start->month === $end->month
            ? "{$start->day}–{$end->translatedFormat('j M')}"
            : "{$start->translatedFormat('j M')} – {$end->translatedFormat('j M')}";

        return new Period(PeriodKind::Week, $start, $end, "Week {$start->isoWeek} of {$start->isoWeekYear}, {$dates}");
    }

    private function month(CarbonImmutable $anchor): Period
    {
        $start = $anchor->startOfMonth();

        return new Period(PeriodKind::Month, $start, $anchor->endOfMonth()->startOfDay(), $start->translatedFormat('F Y'));
    }

    private function season(CarbonImmutable $anchor): Period
    {
        $season = $this->seasons->seasonOn($anchor, $this->settings->seasonDefinition());

        return new Period(PeriodKind::Season, $season['start'], $season['end'], $season['label']);
    }

    private function year(CarbonImmutable $anchor): Period
    {
        return new Period(PeriodKind::Year, $anchor->startOfYear(), $anchor->endOfYear()->startOfDay(), (string) $anchor->year);
    }

    /**
     * From the first day with an entry to the anchor, which is today when nothing else was asked for.
     */
    private function allTime(CarbonImmutable $anchor): Period
    {
        $first = Day::query()->min('date');
        $start = $first === null ? $anchor : CarbonImmutable::parse((string) $first)->startOfDay();

        return new Period(PeriodKind::AllTime, $start->lt($anchor) ? $start : $anchor, $anchor, 'All time');
    }

    private function custom(CarbonImmutable $from, CarbonImmutable $to): Period
    {
        [$start, $end] = $from->gt($to) ? [$to, $from] : [$from, $to];
        $start = $start->startOfDay();
        $end = $end->startOfDay();

        $label = $start->year === $end->year
            ? "{$start->translatedFormat('j M')} – {$end->translatedFormat('j M Y')}"
            : "{$start->translatedFormat('j M Y')} – {$end->translatedFormat('j M Y')}";

        return new Period(PeriodKind::Custom, $start, $end, $label);
    }
}
