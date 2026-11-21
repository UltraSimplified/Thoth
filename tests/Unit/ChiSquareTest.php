<?php

use App\Stats\ChiSquare;

it('gives the familiar five per cent points of the distribution', function (float $statistic, int $degreesOfFreedom) {
    expect(ChiSquare::pValue($statistic, $degreesOfFreedom))->toEqualWithDelta(0.05, 0.0005);
})->with([
    [3.841, 1],
    [5.991, 2],
    [7.815, 3],
    [9.488, 4],
    [11.070, 5],
    [16.919, 9],
    [18.307, 10],
    [31.410, 20],
]);

it('gives the familiar one per cent points of the distribution', function (float $statistic, int $degreesOfFreedom) {
    expect(ChiSquare::pValue($statistic, $degreesOfFreedom))->toEqualWithDelta(0.01, 0.0005);
})->with([
    [6.635, 1],
    [9.210, 2],
    [13.277, 4],
    [23.209, 10],
]);

it('matches the closed form for two degrees of freedom', function (float $statistic) {
    expect(ChiSquare::pValue($statistic, 2))->toEqualWithDelta(exp(-$statistic / 2), 1e-9);
})->with([0.1, 1.0, 4.0, 12.5, 40.0]);

it('is certain when there is no difference, and shrinks as the statistic grows', function () {
    expect(ChiSquare::pValue(0.0, 4))->toBe(1.0)
        ->and(ChiSquare::pValue(-1.0, 4))->toBe(1.0)
        ->and(ChiSquare::pValue(2.0, 4))->toBeGreaterThan(ChiSquare::pValue(8.0, 4))
        ->and(ChiSquare::pValue(200.0, 4))->toBeLessThan(1e-30)
        ->and(ChiSquare::pValue(5.0, 0))->toBe(1.0);
});
