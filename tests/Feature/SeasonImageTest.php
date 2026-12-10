<?php

use App\Models\User;
use App\Season;
use App\SeasonDefinition;
use App\Services\AppSettings;
use App\Services\SeasonImageStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('scans');
    Date::setTestNow(CarbonImmutable::parse('2026-12-09 09:00', 'Europe/London'));
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Celtic);
});

afterEach(fn () => Date::setTestNow());

function uploadSeasonImage(string $season, string $definition = 'celtic', int $width = 900, int $height = 600): TestResponse
{
    return test()->post(route('seasons.image.update', [$definition, $season]), [
        'image' => UploadedFile::fake()->image('tapestry.png', $width, $height),
    ]);
}

function todaysSeason(): array
{
    return test()->get(route('today'))->viewData('page')['props']['sky']['season'];
}

it('keeps an upload cropped square in the member\'s own folder', function () {
    uploadSeasonImage('samhain', width: 900, height: 600)->assertRedirect();

    $path = "{$this->member->id}/seasons/samhain.webp";
    Storage::disk('scans')->assertExists($path);

    $size = getimagesizefromstring(Storage::disk('scans')->get($path));

    expect([$size[0], $size[1]])->toBe([SeasonImageStore::SIZE, SeasonImageStore::SIZE])
        ->and($size['mime'])->toBe('image/webp');
});

it('shows the standard image on Today until the member uploads their own, then theirs', function () {
    expect(todaysSeason())->toMatchArray(['key' => 'samhain', 'image' => asset('images/seasons/samhain.webp')]);

    uploadSeasonImage('samhain');
    $first = todaysSeason()['image'];
    uploadSeasonImage('samhain');
    $second = todaysSeason()['image'];

    expect($first)->toStartWith(route('seasons.image', ['celtic', 'samhain']).'?v=')
        ->and($second)->toStartWith(route('seasons.image', ['celtic', 'samhain']).'?v=')
        ->and($second)->not->toBe($first);
});

it('serves the member\'s image of a season and nothing for a season without one', function () {
    uploadSeasonImage('samhain');

    $this->get(todaysSeason()['image'])
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');

    $this->get(route('seasons.image', ['celtic', 'imbolc']))->assertNotFound();
    $this->get('/seasons/celtic/midwinter/image')->assertNotFound();
    $this->get('/seasons/lunar/samhain/image')->assertNotFound();
});

it('has no image for a season outside the definition, such as Celtic Spring', function () {
    $this->get(route('seasons.image', ['celtic', 'spring']))->assertNotFound();
    uploadSeasonImage('spring', 'celtic')->assertNotFound();
    $this->delete(route('seasons.image.destroy', ['celtic', 'spring']))->assertNotFound();

    expect(Storage::disk('scans')->allFiles())->toBe([]);
});

it('keeps Astronomical\'s images apart from Meteorological\'s, though their seasons share names', function () {
    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Astronomical);
    uploadSeasonImage('autumn', 'meteorological');

    expect(todaysSeason())->toMatchArray(['key' => 'autumn', 'image' => asset('images/seasons/astronomical-autumn.webp')]);

    uploadSeasonImage('autumn', 'astronomical');

    Storage::disk('scans')->assertExists("{$this->member->id}/seasons/autumn.webp");
    Storage::disk('scans')->assertExists("{$this->member->id}/seasons/astronomical-autumn.webp");
    expect(todaysSeason()['image'])->toStartWith(route('seasons.image', ['astronomical', 'autumn']).'?v=');

    $this->delete(route('seasons.image.destroy', ['astronomical', 'autumn']))->assertRedirect();

    Storage::disk('scans')->assertExists("{$this->member->id}/seasons/autumn.webp");
    expect(todaysSeason()['image'])->toBe(asset('images/seasons/astronomical-autumn.webp'));
});

it('ships a standard square image for every season of every definition', function () {
    foreach (SeasonDefinition::cases() as $definition) {
        foreach ($definition->seasons() as $season) {
            $path = public_path('images/seasons/'.SeasonImageStore::slot($definition, $season).'.webp');

            expect($path)->toBeFile();

            $size = getimagesize($path);

            expect([$size[0], $size[1]])->toBe([SeasonImageStore::SIZE, SeasonImageStore::SIZE])
                ->and($size['mime'])->toBe('image/webp');
        }
    }
});

it('removes a season\'s image so the standard one comes back', function () {
    uploadSeasonImage('samhain');

    $this->delete(route('seasons.image.destroy', ['celtic', 'samhain']))->assertRedirect();

    Storage::disk('scans')->assertMissing("{$this->member->id}/seasons/samhain.webp");
    expect(todaysSeason()['image'])->toBe(asset('images/seasons/samhain.webp'));
    $this->get(route('seasons.image', ['celtic', 'samhain']))->assertNotFound();
});

it('refuses a file that is not an image, or one that cannot be read', function () {
    $this->post(route('seasons.image.update', ['celtic', 'samhain']), [
        'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('image');

    $this->post(route('seasons.image.update', ['celtic', 'samhain']), [
        'image' => UploadedFile::fake()->createWithContent('broken.png', 'not really a picture'),
    ])->assertSessionHasErrors(['image' => 'We could not read that image. Try a JPEG, PNG or WebP.']);

    expect(Storage::disk('scans')->allFiles())->toBe([])
        ->and(todaysSeason()['image'])->toBe(asset('images/seasons/samhain.webp'));
});

it('neither shows nor serves another member\'s image of a season', function () {
    $other = User::factory()->create();
    $this->actingAs($other);
    uploadSeasonImage('samhain');
    $theirs = app(SeasonImageStore::class)->uploadedUrl(SeasonDefinition::Celtic, Season::Samhain);

    $this->actingAs($this->member);

    expect(todaysSeason()['image'])->toBe(asset('images/seasons/samhain.webp'));
    $this->get($theirs)->assertNotFound();
});

it('offers an upload for each season of the chosen definition in settings', function () {
    uploadSeasonImage('beltane');

    $this->get(route('settings'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('seasonImages.0', [
                'definition' => 'celtic',
                'key' => 'samhain',
                'name' => 'Samhain',
                'image' => asset('images/seasons/samhain.webp'),
                'uploaded' => false,
            ])
            ->where('seasonImages.1.key', 'imbolc')
            ->where('seasonImages.2.key', 'beltane')
            ->where('seasonImages.2.image', fn (string $image): bool => str_starts_with($image, route('seasons.image', ['celtic', 'beltane']).'?v='))
            ->where('seasonImages.2.uploaded', true)
            ->where('seasonImages.3.key', 'lughnasadh')
        );

    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Meteorological);

    $this->get(route('settings'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('seasonImages', fn ($seasons): bool => collect($seasons)->pluck('key')->all() === ['spring', 'summer', 'autumn', 'winter'])
            ->where('seasonImages.0.definition', 'meteorological')
        );

    app(AppSettings::class)->setSeasonDefinition(SeasonDefinition::Astronomical);

    $this->get(route('settings'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('seasonImages', fn ($seasons): bool => collect($seasons)->pluck('definition')->unique()->all() === ['astronomical'])
        );
});

it('takes a member\'s season images with them when they are deleted', function () {
    uploadSeasonImage('samhain');

    $this->member->delete();

    Storage::disk('scans')->assertMissing("{$this->member->id}/seasons/samhain.webp");
});
