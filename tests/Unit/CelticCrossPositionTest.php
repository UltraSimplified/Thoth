<?php

use App\CelticCrossPosition;

it('names the ten positions for the day in Waite\'s order', function () {
    expect(array_map(fn (CelticCrossPosition $position): string => $position->label(), CelticCrossPosition::cases()))
        ->toBe([
            'The heart of the day',
            'What helps or hinders it',
            'The best it can reach',
            'What drives it underneath',
            'What is passing',
            'What is coming',
            'How you meet it',
            'The people and setting around you',
            'Hopes and fears',
            'How it resolves',
        ])
        ->and(array_map(fn (CelticCrossPosition $position): int => $position->value, CelticCrossPosition::cases()))
        ->toBe(range(1, 10));
});

it('gives the first position the significator and positions 2 to 6 as neighbours', function () {
    $first = CelticCrossPosition::Heart;

    expect($first->neighboursSignificator())->toBeTrue()
        ->and(array_map(fn (CelticCrossPosition $position): int => $position->value, $first->neighbours()))
        ->toBe([2, 3, 4, 5, 6]);
});

it('gives the second position only the significator and position 1', function () {
    expect(CelticCrossPosition::Crossing->neighboursSignificator())->toBeTrue()
        ->and(CelticCrossPosition::Crossing->neighbours())->toBe([CelticCrossPosition::Heart]);
});

it('gives positions 3 to 6 position 1 alone', function (CelticCrossPosition $position) {
    expect($position->neighboursSignificator())->toBeFalse()
        ->and($position->neighbours())->toBe([CelticCrossPosition::Heart]);
})->with([
    CelticCrossPosition::Crown,
    CelticCrossPosition::Foundation,
    CelticCrossPosition::Passing,
    CelticCrossPosition::Coming,
]);

it('gives each staff position the ones directly above and below it', function (int $position, array $expected) {
    $staff = CelticCrossPosition::from($position);

    expect($staff->neighboursSignificator())->toBeFalse()
        ->and(array_map(fn (CelticCrossPosition $neighbour): int => $neighbour->value, $staff->neighbours()))
        ->toBe($expected);
})->with([
    'the bottom' => [7, [8]],
    'position 8' => [8, [7, 9]],
    'position 9' => [9, [8, 10]],
    'the top' => [10, [9]],
]);

it('keeps neighbours mutual', function () {
    foreach (CelticCrossPosition::cases() as $position) {
        foreach ($position->neighbours() as $neighbour) {
            expect($neighbour->neighbours())->toContain($position);
        }
    }
});

it('gives every position an opening sentence that names the card', function (CelticCrossPosition $position) {
    expect($position->lens())->toContain(':card')
        ->and($position->waiteName())->not->toBe('');
})->with(CelticCrossPosition::cases());
