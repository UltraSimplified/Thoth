<?php

use App\Dignity;
use App\Models\Card;
use App\Services\ElementalDignity;

/**
 * A card with only the element that dignities read. Planetary Majors have none.
 */
function cardOfElement(?string $element, string $name = 'A card'): Card
{
    return new Card(['name' => $name, 'element' => $element]);
}

it('treats Fire with Water and Air with Earth as contrary, either way round', function (string $first, string $second) {
    expect(ElementalDignity::areContrary($first, $second))->toBeTrue()
        ->and(ElementalDignity::areContrary($second, $first))->toBeTrue();
})->with([
    ['fire', 'water'],
    ['air', 'earth'],
]);

it('treats every other pairing, the same element included, as friendly', function (string $first, string $second) {
    expect(ElementalDignity::areContrary($first, $second))->toBeFalse();
})->with([
    ['fire', 'fire'],
    ['fire', 'air'],
    ['fire', 'earth'],
    ['water', 'water'],
    ['water', 'air'],
    ['water', 'earth'],
    ['air', 'air'],
    ['earth', 'earth'],
]);

it('weakens Five of Wands between the Six and the Queen of Cups', function () {
    $fiveOfWands = cardOfElement('fire', 'Five of Wands');

    expect(ElementalDignity::of($fiveOfWands, [cardOfElement('water', 'Six of Cups'), cardOfElement('water', 'Queen of Cups')]))
        ->toBe(Dignity::Weakened);
});

it('strengthens Five of Wands between Two of Swords and The Lovers', function () {
    $fiveOfWands = cardOfElement('fire', 'Five of Wands');

    expect(ElementalDignity::of($fiveOfWands, [cardOfElement('air', 'Two of Swords'), cardOfElement('air', 'The Lovers')]))
        ->toBe(Dignity::Strengthened);
});

it('calls a tie mixed', function () {
    expect(ElementalDignity::of(cardOfElement('fire'), [cardOfElement('water'), cardOfElement('fire')]))
        ->toBe(Dignity::Mixed);
});

it('goes by whichever pairing happens more often', function () {
    $neighbours = [cardOfElement('earth'), cardOfElement('earth'), cardOfElement('fire'), cardOfElement('water'), cardOfElement('air')];

    expect(ElementalDignity::of(cardOfElement('earth'), $neighbours))->toBe(Dignity::Strengthened)
        ->and(ElementalDignity::of(cardOfElement('air'), [cardOfElement('earth'), cardOfElement('earth'), cardOfElement('fire')]))->toBe(Dignity::Weakened);
});

it('says nothing of a planetary Major, and lets it change no other card', function () {
    $tower = cardOfElement(null, 'The Tower');

    expect(ElementalDignity::of($tower, [cardOfElement('water'), cardOfElement('fire')]))->toBeNull()
        ->and(ElementalDignity::of(cardOfElement('fire'), [$tower]))->toBeNull()
        ->and(ElementalDignity::of(cardOfElement('fire'), [$tower, cardOfElement('water')]))->toBe(Dignity::Weakened);
});

it('says nothing when a card has no neighbours to count', function () {
    expect(ElementalDignity::of(cardOfElement('fire'), []))->toBeNull();
});
