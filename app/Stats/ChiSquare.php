<?php

namespace App\Stats;

/**
 * The chi-square distribution's upper tail, for the goodness-of-fit verdict (spec 6.4). Written out here
 * because PHP has no built-in for it. The tail is the regularised upper incomplete gamma function Q(k/2, x/2),
 * by series for small x and a continued fraction for large x.
 */
final class ChiSquare
{
    private const MAX_STEPS = 500;

    private const PRECISION = 1e-14;

    /**
     * The chance of a statistic at least this large when the counts differ from the expected ones by luck alone.
     */
    public static function pValue(float $statistic, int $degreesOfFreedom): float
    {
        if ($degreesOfFreedom < 1 || $statistic <= 0) {
            return 1.0;
        }

        return self::upperGamma($degreesOfFreedom / 2, $statistic / 2);
    }

    private static function upperGamma(float $shape, float $x): float
    {
        return $x < $shape + 1
            ? 1 - self::lowerSeries($shape, $x)
            : self::upperFraction($shape, $x);
    }

    /**
     * P(shape, x) from its power series, which converges quickly when x is small against the shape.
     */
    private static function lowerSeries(float $shape, float $x): float
    {
        $term = 1 / $shape;
        $sum = $term;
        $denominator = $shape;

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $denominator++;
            $term *= $x / $denominator;
            $sum += $term;

            if (abs($term) < abs($sum) * self::PRECISION) {
                break;
            }
        }

        return $sum * exp(-$x + $shape * log($x) - self::logGamma($shape));
    }

    /**
     * Q(shape, x) from its continued fraction (modified Lentz), which converges quickly for large x.
     */
    private static function upperFraction(float $shape, float $x): float
    {
        $tiny = 1e-300;
        $b = $x + 1 - $shape;
        $c = 1 / $tiny;
        $d = 1 / $b;
        $fraction = $d;

        for ($step = 1; $step <= self::MAX_STEPS; $step++) {
            $a = -$step * ($step - $shape);
            $b += 2;

            $d = $a * $d + $b;
            $d = abs($d) < $tiny ? $tiny : $d;
            $c = $b + $a / $c;
            $c = abs($c) < $tiny ? $tiny : $c;

            $d = 1 / $d;
            $delta = $d * $c;
            $fraction *= $delta;

            if (abs($delta - 1) < self::PRECISION) {
                break;
            }
        }

        return exp(-$x + $shape * log($x) - self::logGamma($shape)) * $fraction;
    }

    /**
     * The natural log of the gamma function, by the Lanczos approximation (good to about ten places).
     */
    private static function logGamma(float $x): float
    {
        $coefficients = [
            76.18009172947146, -86.50532032941677, 24.01409824083091,
            -1.231739572450155, 0.1208650973866179e-2, -0.5395239384953e-5,
        ];

        $y = $x;
        $tmp = $x + 5.5;
        $tmp -= ($x + 0.5) * log($tmp);
        $series = 1.000000000190015;

        foreach ($coefficients as $coefficient) {
            $series += $coefficient / ++$y;
        }

        return -$tmp + log(2.5066282746310005 * $series / $x);
    }
}
