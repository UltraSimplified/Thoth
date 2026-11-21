<?php

use App\Models\Card;
use App\Models\User;
use App\Models\UserCard;
use Database\Seeders\DeckSeeder;

beforeEach(fn () => $this->seed(DeckSeeder::class));

it('writes major arcana numbers in Roman numerals', function (string $slug, ?string $numeral) {
    expect(Card::where('slug', $slug)->sole()->romanNumeral())->toBe($numeral);
})->with([
    ['the-fool', '0'],
    ['the-magus', 'I'],
    ['the-sun', 'XIX'],
    ['the-aeon', 'XX'],
    ['the-universe', 'XXI'],
    ['ace-of-wands', null],
]);

it('shows the card-back placeholder while the member has no scan', function () {
    $this->actingAs(User::factory()->create());
    $aeon = Card::where('slug', 'the-aeon')->sole();

    expect($aeon->imageUrl())->toBe(asset('images/card-back.svg'))
        ->and($aeon->thumbnailUrl())->toBe(asset('images/card-back.svg'));
});

it('links to the member\'s scan, by size and token, once they have one', function () {
    $this->actingAs(User::factory()->create());
    $aeon = Card::where('slug', 'the-aeon')->sole();
    $token = UserCard::factory()->for($aeon)->scanned()->create()->scan_token;

    expect($aeon->imageUrl())->toBe(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full', 'v' => $token]))
        ->and($aeon->thumbnailUrl())->toBe(route('cards.scan', ['card' => 'the-aeon', 'size' => 'thumb', 'v' => $token]));
});

it('routes card pages by slug', function () {
    expect(Card::where('slug', 'the-aeon')->sole()->getRouteKey())->toBe('the-aeon');
});
