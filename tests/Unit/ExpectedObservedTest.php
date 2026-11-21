<?php

use App\Stats\ExpectedObserved;

const DECK = ['wands' => 14, 'cups' => 14, 'swords' => 14, 'disks' => 14, 'majors' => 22];

it('expects counts in proportion to the deck, not an even split', function () {
    $result = (new ExpectedObserved)->compare(
        ['wands' => 20, 'cups' => 20, 'swords' => 20, 'disks' => 20, 'majors' => 20],
        DECK,
    );

    $rows = collect($result['rows'])->keyBy('key');

    expect($result['total'])->toBe(100)
        ->and($rows['wands']['expected'])->toBe(17.95)
        ->and($rows['majors']['expected'])->toBe(28.21)
        ->and($rows['majors']['difference'])->toBe(-8.21)
        ->and($rows['majors']['observedShare'])->toBe(20.0)
        ->and($rows['majors']['expectedShare'])->toBe(28.2);
});

it('calls counts close to the deck consistent with chance', function () {
    $result = (new ExpectedObserved)->compare(
        ['wands' => 20, 'cups' => 20, 'swords' => 20, 'disks' => 20, 'majors' => 20],
        DECK,
    );

    expect($result['chiSquare'])->toBe(3.32)
        ->and($result['degreesOfFreedom'])->toBe(4)
        ->and($result['pValue'])->toEqualWithDelta(0.505, 0.001)
        ->and($result['verdict'])->toBe('consistent')
        ->and($result['message'])->toContain('Consistent with chance (p = 0.51)');
});

it('calls counts far from the deck unusual, with the reminder about many charts', function () {
    $result = (new ExpectedObserved)->compare(
        ['wands' => 60, 'cups' => 10, 'swords' => 10, 'disks' => 10, 'majors' => 10],
        DECK,
    );

    expect($result['verdict'])->toBe('unusual')
        ->and($result['pValue'])->toBeLessThan(0.001)
        ->and($result['message'])->toContain('Unusual (p < 0.001)')
        ->and($result['message'])->toContain('Many charts are viewed at once');
});

it('declines to judge when any category expects fewer than five draws', function () {
    $result = (new ExpectedObserved)->compare(
        ['wands' => 5, 'cups' => 4, 'swords' => 4, 'disks' => 3, 'majors' => 4],
        DECK,
    );

    expect($result['total'])->toBe(20)
        ->and($result['verdict'])->toBe('too_few')
        ->and($result['pValue'])->toBeNull()
        ->and($result['message'])->toContain('Too few draws to judge');
});

it('judges once every category expects five, which is 28 draws for this deck', function () {
    $enough = (new ExpectedObserved)->compare(['wands' => 6, 'cups' => 6, 'swords' => 5, 'disks' => 5, 'majors' => 6], DECK);
    $notYet = (new ExpectedObserved)->compare(['wands' => 6, 'cups' => 6, 'swords' => 5, 'disks' => 5, 'majors' => 5], DECK);

    expect($enough['total'])->toBe(28)
        ->and($enough['verdict'])->not->toBe('too_few')
        ->and($notYet['total'])->toBe(27)
        ->and($notYet['verdict'])->toBe('too_few');
});

it('says so when there are no draws at all', function () {
    $result = (new ExpectedObserved)->compare([], DECK);

    expect($result['total'])->toBe(0)
        ->and($result['chiSquare'])->toBeNull()
        ->and($result['verdict'])->toBe('too_few')
        ->and($result['message'])->toBe('No draws in this period yet.')
        ->and($result['rows'])->toHaveCount(5);
});
