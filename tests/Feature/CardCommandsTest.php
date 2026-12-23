<?php

use App\Models\Card;
use App\Models\User;
use App\Models\UserCard;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->scanFolders = [];
});

it('passes the link check when every card page resolves', function () {
    Http::fake(['*' => Http::response('', 200)]);

    $this->artisan('cards:verify-links')
        ->expectsOutputToContain('All 78 card links resolve.')
        ->assertExitCode(0);
});

it('reports each card page that no longer resolves and fails', function () {
    Http::fake(fn ($request) => str_contains($request->url(), 'seven-of-disks')
        ? Http::response('', 404)
        : Http::response('', 200));

    $this->artisan('cards:verify-links')
        ->expectsOutputToContain('Seven of Disks')
        ->expectsOutputToContain('1 of 78 card links did not resolve.')
        ->assertExitCode(1);
});

it('retries a link that refuses HEAD with GET', function () {
    Http::fake([
        'thothreadings.com/xx-the-aeon/' => Http::sequence()
            ->push('', 405)
            ->push('', 200),
        '*' => Http::response('', 200),
    ]);

    $this->artisan('cards:verify-links')->assertExitCode(0);

    Http::assertSent(fn ($request) => $request->method() === 'GET');
});

/**
 * A folder holding a readable scan of The Aeon and one that matches no card. Deleted after each test.
 */
function scanFolder(TestCase $test): string
{
    $directory = storage_path('framework/testing/scans-'.uniqid());
    File::makeDirectory($directory, 0755, true);

    $scan = imagecreatetruecolor(600, 1000);
    imagepng($scan, $directory.'/The Aeon.png');
    imagepng($scan, $directory.'/Mystery.png');

    $test->scanFolders[] = $directory;

    return $directory;
}

afterEach(function () {
    foreach ($this->scanFolders as $directory) {
        File::deleteDirectory($directory);
    }
});

it('stores a cropped full image and thumbnail for each matching scan, for the administrator by default', function () {
    Storage::fake('scans');
    $admin = User::factory()->admin()->create(['email' => 'owner@example.com']);

    $this->artisan('cards:import-images', ['dir' => scanFolder($this)])
        ->expectsOutputToContain('Imported 1 card image for owner@example.com.')
        ->expectsOutputToContain('No card matches: Mystery.png')
        ->assertExitCode(0);

    Storage::disk('scans')->assertExists("{$admin->id}/the-aeon.webp");
    Storage::disk('scans')->assertExists("{$admin->id}/thumbs/the-aeon.webp");

    $full = getimagesizefromstring(Storage::disk('scans')->get("{$admin->id}/the-aeon.webp"));
    $thumbnail = getimagesizefromstring(Storage::disk('scans')->get("{$admin->id}/thumbs/the-aeon.webp"));

    $this->actingAs($admin);

    expect($full[0])->toBe(800)
        ->and($thumbnail[0])->toBe(200)
        ->and(Card::where('slug', 'the-aeon')->sole()->imageUrl())
        ->toStartWith(route('cards.scan', ['card' => 'the-aeon', 'size' => 'full']));
});

it('imports for the member named by email and changes no one else\'s images', function () {
    Storage::fake('scans');
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create(['email' => 'member@example.com']);

    $this->artisan('cards:import-images', ['dir' => scanFolder($this), '--member' => 'member@example.com'])
        ->expectsOutputToContain('Imported 1 card image for member@example.com.')
        ->assertExitCode(0);

    Storage::disk('scans')->assertExists("{$member->id}/the-aeon.webp");
    expect(Storage::disk('scans')->allFiles((string) $admin->id))->toBe([])
        ->and(UserCard::withoutGlobalScopes()->where('user_id', $admin->id)->exists())->toBeFalse();
});

it('stops without importing when the email matches no account', function () {
    Storage::fake('scans');
    User::factory()->admin()->create();

    $this->artisan('cards:import-images', ['dir' => scanFolder($this), '--member' => 'nobody@example.com'])
        ->expectsOutputToContain('No account has the email address nobody@example.com. Nothing was imported.')
        ->assertExitCode(1);

    expect(Storage::disk('scans')->allFiles())->toBe([]);
});

it('stops without importing when no member is named and there is no administrator', function () {
    Storage::fake('scans');
    User::factory()->create();

    $this->artisan('cards:import-images', ['dir' => scanFolder($this)])
        ->expectsOutputToContain('There is no administrator to import for.')
        ->assertExitCode(1);

    expect(Storage::disk('scans')->allFiles())->toBe([]);
});

it('serves the card-back placeholder shipped with the app', function () {
    expect(file_exists(public_path('images/card-back.svg')))->toBeTrue();
});
