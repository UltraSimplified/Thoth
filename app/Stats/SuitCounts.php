<?php

namespace App\Stats;

use App\Models\Card;
use Illuminate\Support\Collection;

/**
 * Analysis 1 (spec 6.2): how many draws came from each suit and from the Major Arcana, month by month, with the
 * month's dominant suit and a test of the period's counts against the deck's composition.
 */
final class SuitCounts
{
    /**
     * In stacking and legend order. The order is fixed, and chosen so that neighbours stay easy to tell apart in
     * all three themes, including for colour-blind readers.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'wands' => 'Wands',
        'majors' => 'Major Arcana',
        'swords' => 'Swords',
        'cups' => 'Cups',
        'disks' => 'Disks',
    ];

    /**
     * How many of the 78 cards belong to each category.
     *
     * @var array<string, int>
     */
    private const DECK_WEIGHTS = [
        'wands' => 14,
        'cups' => 14,
        'swords' => 14,
        'disks' => 14,
        'majors' => 22,
    ];

    public function __construct(private readonly ExpectedObserved $comparison) {}

    /**
     * @param  Collection<int, Draw>  $draws
     * @return array{
     *     categories: list<array{key: string, label: string}>,
     *     months: list<array{label: string, counts: array<string, int>, total: int, dominant: list<string>}>,
     *     totals: array{counts: array<string, int>, total: int, shares: array<string, float>},
     *     test: array<string, mixed>
     * }
     */
    public function analyse(Period $period, Collection $draws): array
    {
        $months = [];

        foreach ($period->monthBuckets() as $bucket) {
            $months[$bucket['key']] = ['label' => $bucket['label'], 'counts' => $this->emptyCounts()];
        }

        $totals = $this->emptyCounts();

        foreach ($draws as $draw) {
            $category = $this->categoryOf($draw->card);
            $totals[$category]++;

            $key = $draw->date->format('Y-m');

            if (isset($months[$key])) {
                $months[$key]['counts'][$category]++;
            }
        }

        $test = $this->comparison->compare($totals, self::DECK_WEIGHTS);

        $test['rows'] = array_map(
            fn (array $row): array => $row + ['label' => self::CATEGORIES[$row['key']]],
            $this->inChartOrder($test['rows']),
        );

        return [
            'categories' => array_map(
                fn (string $key, string $label): array => ['key' => $key, 'label' => $label],
                array_keys(self::CATEGORIES),
                array_values(self::CATEGORIES),
            ),
            'months' => array_values(array_map(
                fn (array $month): array => $month + [
                    'total' => array_sum($month['counts']),
                    'dominant' => $this->dominantSuits($month['counts']),
                ],
                $months,
            )),
            'totals' => [
                'counts' => $totals,
                'total' => array_sum($totals),
                'shares' => $this->shares($totals),
            ],
            'test' => $test,
        ];
    }

    /**
     * Each category's share of this period beside the previous one, and the change in percentage points.
     *
     * @param  array<string, int>  $current
     * @param  array<string, int>  $previous
     * @return list<array{key: string, label: string, current: int, previous: int, currentShare: float, previousShare: float, change: float}>
     */
    public function compare(array $current, array $previous): array
    {
        $currentShares = $this->shares($current);
        $previousShares = $this->shares($previous);

        return array_map(
            fn (string $key, string $label): array => [
                'key' => $key,
                'label' => $label,
                'current' => $current[$key] ?? 0,
                'previous' => $previous[$key] ?? 0,
                'currentShare' => $currentShares[$key],
                'previousShare' => $previousShares[$key],
                'change' => round($currentShares[$key] - $previousShares[$key], 1),
            ],
            array_keys(self::CATEGORIES),
            array_values(self::CATEGORIES),
        );
    }

    /**
     * @return array<string, int>
     */
    private function emptyCounts(): array
    {
        return array_fill_keys(array_keys(self::CATEGORIES), 0);
    }

    private function categoryOf(Card $card): string
    {
        return $card->suit->value ?? 'majors';
    }

    /**
     * The suits (not the Majors) with the most draws, or none when nothing was drawn. A tie names them all.
     *
     * @param  array<string, int>  $counts
     * @return list<string>
     */
    private function dominantSuits(array $counts): array
    {
        $suits = array_diff_key($counts, ['majors' => 0]);
        $most = $suits === [] ? 0 : max($suits);

        if ($most === 0) {
            return [];
        }

        return array_map(
            fn (string $key): string => self::CATEGORIES[$key],
            array_keys(array_filter($suits, fn (int $count): bool => $count === $most)),
        );
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, float>
     */
    private function shares(array $counts): array
    {
        $total = array_sum($counts);

        return array_map(
            fn (int $count): float => $total > 0 ? round($count / $total * 100, 1) : 0.0,
            $counts + $this->emptyCounts(),
        );
    }

    /**
     * @param  list<array{key: string, observed: int, expected: float, difference: float, observedShare: float, expectedShare: float}>  $rows
     * @return list<array{key: string, observed: int, expected: float, difference: float, observedShare: float, expectedShare: float}>
     */
    private function inChartOrder(array $rows): array
    {
        $order = array_flip(array_keys(self::CATEGORIES));

        usort($rows, fn (array $a, array $b): int => $order[$a['key']] <=> $order[$b['key']]);

        return $rows;
    }
}
