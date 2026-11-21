<?php

namespace App\Stats;

/**
 * Sets observed counts against the counts a random draw from the deck would give (spec 6.4). Expected counts
 * follow the deck's composition, not an even split: 22 Majors against 14 cards in each suit, and so on.
 */
final class ExpectedObserved
{
    /**
     * A chi-square test is only trusted when every category expects at least this many.
     */
    public const MIN_EXPECTED = 5;

    /**
     * Below this chance, the counts are called unusual.
     */
    public const UNUSUAL_BELOW = 0.05;

    /**
     * @param  array<string, int>  $observed  counts by category
     * @param  array<string, int|float>  $weights  how many cards of the deck belong to each category
     * @return array{
     *     total: int,
     *     rows: list<array{key: string, observed: int, expected: float, difference: float, observedShare: float, expectedShare: float}>,
     *     chiSquare: float|null,
     *     degreesOfFreedom: int,
     *     pValue: float|null,
     *     verdict: string,
     *     message: string
     * }
     */
    public function compare(array $observed, array $weights): array
    {
        $total = array_sum($observed);
        $weightTotal = array_sum($weights);

        $rows = [];
        $statistic = 0.0;
        $smallestExpected = null;

        foreach ($weights as $key => $weight) {
            $count = $observed[$key] ?? 0;
            $expectedShare = $weightTotal > 0 ? $weight / $weightTotal : 0.0;
            $expected = $total * $expectedShare;

            $rows[] = [
                'key' => (string) $key,
                'observed' => $count,
                'expected' => round($expected, 2),
                'difference' => round($count - $expected, 2),
                'observedShare' => $total > 0 ? round($count / $total * 100, 1) : 0.0,
                'expectedShare' => round($expectedShare * 100, 1),
            ];

            if ($expected > 0) {
                $statistic += ($count - $expected) ** 2 / $expected;
            }

            $smallestExpected = $smallestExpected === null ? $expected : min($smallestExpected, $expected);
        }

        $degreesOfFreedom = max(0, count($weights) - 1);

        if ($total === 0 || $smallestExpected < self::MIN_EXPECTED) {
            return $this->result($total, $rows, $statistic, $degreesOfFreedom, null, Verdict::TooFew);
        }

        $pValue = ChiSquare::pValue($statistic, $degreesOfFreedom);

        return $this->result(
            $total,
            $rows,
            $statistic,
            $degreesOfFreedom,
            $pValue,
            $pValue < self::UNUSUAL_BELOW ? Verdict::Unusual : Verdict::Consistent,
        );
    }

    /**
     * @param  list<array{key: string, observed: int, expected: float, difference: float, observedShare: float, expectedShare: float}>  $rows
     * @return array{
     *     total: int,
     *     rows: list<array{key: string, observed: int, expected: float, difference: float, observedShare: float, expectedShare: float}>,
     *     chiSquare: float|null,
     *     degreesOfFreedom: int,
     *     pValue: float|null,
     *     verdict: string,
     *     message: string
     * }
     */
    private function result(int $total, array $rows, float $statistic, int $degreesOfFreedom, ?float $pValue, Verdict $verdict): array
    {
        return [
            'total' => $total,
            'rows' => $rows,
            'chiSquare' => $total === 0 ? null : round($statistic, 2),
            'degreesOfFreedom' => $degreesOfFreedom,
            'pValue' => $pValue === null ? null : round($pValue, 4),
            'verdict' => $verdict->value,
            'message' => $this->message($verdict, $total, $pValue),
        ];
    }

    private function message(Verdict $verdict, int $total, ?float $pValue): string
    {
        $p = $pValue === null ? '' : ($pValue < 0.001 ? 'p < 0.001' : 'p = '.number_format($pValue, 2));

        return match (true) {
            $total === 0 => 'No draws in this period yet.',
            $verdict === Verdict::TooFew => 'Too few draws to judge. A chi-square test needs at least '.self::MIN_EXPECTED.' expected in every category, and this period has fewer than that in at least one.',
            $verdict === Verdict::Consistent => "Consistent with chance ({$p}). These counts are about what a random draw from the deck would give.",
            default => "Unusual ({$p}). These counts differ from a random draw by more than luck usually allows. Many charts are viewed at once, so a few will look unusual by chance alone.",
        };
    }
}
