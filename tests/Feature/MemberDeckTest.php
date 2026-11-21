<?php

use App\Models\Card;
use App\Models\User;
use App\Models\UserCard;
use App\Services\MemberDeck;
use Database\Seeders\DeckSeeder;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->aeon = Card::where('slug', 'the-aeon')->sole();
    $this->alice = User::factory()->create();
    $this->bob = User::factory()->create();
});

it('keeps each member\'s card rows out of every other member\'s sight', function () {
    UserCard::factory()->for($this->alice)->for($this->aeon)->create(['personal_note' => 'Alice on the Aeon']);

    $this->actingAs($this->bob);

    expect(UserCard::query()->count())->toBe(0);
});

it('gives each member their own notes and scan tokens from the same instance', function () {
    $deck = app(MemberDeck::class);

    $this->actingAs($this->alice);
    $deck->saveNote($this->aeon, 'Renewal, not an ending.');
    $aliceToken = $deck->recordScan($this->aeon);

    $this->actingAs($this->bob);
    expect($deck->note($this->aeon))->toBeNull()
        ->and($deck->scanToken($this->aeon))->toBeNull();
    $deck->saveNote($this->aeon, 'Judgement, rewritten.');

    $this->actingAs($this->alice);
    expect($deck->note($this->aeon))->toBe('Renewal, not an ending.')
        ->and($deck->scanToken($this->aeon))->toBe($aliceToken);

    $this->actingAs($this->bob);
    expect($deck->note($this->aeon))->toBe('Judgement, rewritten.');
});

it('sees a change made to a member\'s card row outside the service', function () {
    $this->actingAs($this->alice);
    $deck = app(MemberDeck::class);
    expect($deck->note($this->aeon))->toBeNull();

    UserCard::factory()->for($this->aeon)->create(['personal_note' => 'Written elsewhere']);

    expect($deck->note($this->aeon))->toBe('Written elsewhere');
});

it('gives the card back for a card with no scan', function () {
    $this->actingAs($this->alice);
    app(MemberDeck::class)->saveNote($this->aeon, 'A note, but no scan');

    expect($this->aeon->imageUrl())->toBe(asset('images/card-back.svg'));
});

it('reads a member\'s note into the card data every page uses', function () {
    $this->actingAs($this->alice);
    app(MemberDeck::class)->saveNote($this->aeon, 'Renewal, not an ending.');

    $card = collect($this->get(route('cards'))->viewData('page')['props']['cards'])->firstWhere('slug', 'the-aeon');

    expect($card['personalNote'])->toBe('Renewal, not an ending.');
});
