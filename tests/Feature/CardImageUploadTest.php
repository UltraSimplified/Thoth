<?php

use App\Models\Card;
use App\Models\User;
use App\Models\UserCard;
use App\Services\MemberDeck;
use Database\Seeders\DeckSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->aeon = Card::where('slug', 'the-aeon')->sole();
    Storage::fake('scans');
});

it('stores an uploaded scan in the member\'s own folder, cropped and resized like an import', function () {
    $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->image('scan.png', 600, 1000),
    ])->assertRedirect();

    $folder = (string) $this->user->id;
    Storage::disk('scans')->assertExists("{$folder}/the-aeon.webp");
    Storage::disk('scans')->assertExists("{$folder}/thumbs/the-aeon.webp");

    $full = getimagesizefromstring(Storage::disk('scans')->get("{$folder}/the-aeon.webp"));
    $thumbnail = getimagesizefromstring(Storage::disk('scans')->get("{$folder}/thumbs/the-aeon.webp"));

    expect($full[0])->toBe(800)
        ->and($thumbnail[0])->toBe(200);
});

it('gives each new scan a new address so the browser does not keep the old one', function () {
    $upload = fn () => $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->image('scan.png', 600, 1000),
    ]);

    $none = $this->aeon->imageUrl();
    $upload();
    $first = $this->aeon->imageUrl();
    $upload();
    $second = $this->aeon->imageUrl();

    expect($none)->toBe(asset('images/card-back.svg'))
        ->and($first)->toStartWith(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']).'?v=')
        ->and($second)->toStartWith(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']).'?v=')
        ->and($second)->not->toBe($first);
});

it('leaves another member\'s image of the card alone', function () {
    $other = User::factory()->create();
    $theirs = UserCard::factory()->for($other)->for($this->aeon)->scanned()->create();
    Storage::disk('scans')->put("{$other->id}/the-aeon.webp", 'their scan');

    $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->image('scan.png', 600, 1000),
    ])->assertRedirect();

    expect(Storage::disk('scans')->get("{$other->id}/the-aeon.webp"))->toBe('their scan')
        ->and(UserCard::withoutGlobalScopes()->find($theirs->id)->scan_token)->toBe($theirs->scan_token);
});

it('refuses a file that is not an image and keeps the existing image', function () {
    $token = app(MemberDeck::class)->recordScan($this->aeon);
    Storage::disk('scans')->put("{$this->user->id}/the-aeon.webp", 'old scan');

    $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors('image');

    expect(Storage::disk('scans')->get("{$this->user->id}/the-aeon.webp"))->toBe('old scan')
        ->and(app(MemberDeck::class)->scanToken($this->aeon))->toBe($token);
});

it('refuses an image that cannot be decoded', function () {
    $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->createWithContent('truncated.png', "\x89PNG\r\n\x1a\n"),
    ])->assertSessionHasErrors('image');

    Storage::disk('scans')->assertMissing("{$this->user->id}/the-aeon.webp");
    expect(app(MemberDeck::class)->scanToken($this->aeon))->toBeNull();
});

it('requires a signed-in member to replace a card image', function () {
    auth()->forgetGuards();

    $this->post(route('cards.image.update', 'the-aeon'), [
        'image' => UploadedFile::fake()->image('scan.png', 600, 1000),
    ])->assertRedirect(route('login'));

    expect(Storage::disk('scans')->allFiles())->toBe([]);
});
