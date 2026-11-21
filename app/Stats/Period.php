<?php

namespace App\Stats;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A run of whole days that an analysis covers, with both ends included.
 */
final readonly class Period
{
    public function __construct(
        public PeriodKind $kind,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $label,
    ) {}

    /**
     * How many days the period spans, counting both ends.
     */
    public function dayCount(): int
    {
        return (int) $this->start->diffInDays($this->end) + 1;
    }

    public function contains(CarbonInterface $date): bool
    {
        return $date->toDateString() >= $this->start->toDateString()
            && $date->toDateString() <= $this->end->toDateString();
    }

    /**
     * Each calendar month the period touches, cut to the period, for the per-month charts.
     *
     * @return list<array{label: string, key: string, start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function monthBuckets(): array
    {
        $buckets = [];

        for ($month = $this->start->startOfMonth(); $month->lte($this->end); $month = $month->addMonthNoOverflow()) {
            $buckets[] = [
                'label' => $month->translatedFormat('M Y'),
                'key' => $month->format('Y-m'),
                'start' => $month->lt($this->start) ? $this->start : $month,
                'end' => $month->endOfMonth()->gt($this->end) ? $this->end : $month->endOfMonth()->startOfDay(),
            ];
        }

        return $buckets;
    }

    /**
     * @return array{kind: string, label: string, start: string, end: string, days: int}
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'label' => $this->label,
            'start' => $this->start->toDateString(),
            'end' => $this->end->toDateString(),
            'days' => $this->dayCount(),
        ];
    }
}
