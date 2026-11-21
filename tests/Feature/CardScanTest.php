<?php

use App\Models\Card;
use App\Models\User;
use App\Models\UserCard;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    Storage::fake('scans');
    $this->member = User::factory()->create();
    $this->other = User::factory()->create();
    $this->aeon = Card::where('slug', 'the-aeon')->sole();
});

/**
 * Give a member a stored scan of a card: the files on the scans disk and the token that points at them.
 */
function giveScan(User $member, Card $card, string $bytes = 'scan'): string
{
    Storage::disk('scans')->put("{$member->id}/{$card->slug}.webp", $bytes);
    Storage::disk('scans')->put("{$member->id}/thumbs/{$card->slug}.webp", "{$bytes} thumbnail");

    return UserCard::factory()->for($member)->for($card)->scanned()->create()->scan_token;
}

it('serves a member their own scan, cached privately until it is replaced', function () {
    giveScan($this->member, $this->aeon, 'my aeon');

    $full = $this->actingAs($this->member)->get(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']));
    $thumbnail = $this->actingAs($this->member)->get(route('cards.scan', ['card' => 'the-aeon', 'size' => 'thumb']));

    $full->assertOk();
    expect($full->streamedContent())->toBe('my aeon')
        ->and($thumbnail->streamedContent())->toBe('my aeon thumbnail')
        ->and($full->headers->get('Cache-Control'))->toContain('private')
        ->toContain('max-age=31536000')
        ->toContain('immutable');
});

it('sends a guest who asks for a scan to the login page', function () {
    giveScan($this->member, $this->aeon);

    $this->get(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']))->assertRedirect(route('login'));
});

it('finds no scan for a card the member has not scanned, even when another member has', function () {
    giveScan($this->other, $this->aeon);

    $this->actingAs($this->member)
        ->get(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']))
        ->assertNotFound();
});

it('finds no scan when the file has gone missing', function () {
    giveScan($this->member, $this->aeon);
    Storage::disk('scans')->delete("{$this->member->id}/the-aeon.webp");

    $this->actingAs($this->member)
        ->get(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']))
        ->assertNotFound();
});

it('only serves the two stored sizes', function () {
    giveScan($this->member, $this->aeon);

    $this->actingAs($this->member)->get('/cards/the-aeon/scan/huge')->assertNotFound();
});

it('shows the card back to a member without a scan when another member has one', function () {
    $token = giveScan($this->other, $this->aeon);

    $this->actingAs($this->member);
    expect($this->aeon->imageUrl())->toBe(asset('images/card-back.svg'));

    $this->actingAs($this->other);
    expect($this->aeon->imageUrl())->toBe(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full', 'v' => $token]));
});

it('makes the same number of queries on the Cards page however many cards have scans', function () {
    $queriesOnCardsPage = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->member)->get(route('cards'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $withoutScans = $queriesOnCardsPage();

    Card::query()->take(40)->get()->each(fn (Card $card) => giveScan($this->member, $card));
    app()->forgetScopedInstances();

    expect($withoutScans)->toBeLessThan(20)
        ->and($queriesOnCardsPage())->toBe($withoutScans);
});

it('removes a deleted member\'s scans and keeps everyone else\'s', function () {
    giveScan($this->member, $this->aeon);
    giveScan($this->other, $this->aeon);

    $this->member->delete();

    expect(Storage::disk('scans')->allFiles((string) $this->member->id))->toBe([])
        ->and(Storage::disk('scans')->allFiles((string) $this->other->id))
        ->toBe(["{$this->other->id}/the-aeon.webp", "{$this->other->id}/thumbs/the-aeon.webp"]);
});
