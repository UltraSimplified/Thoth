<?php

namespace App\Services;

use App\Models\Scopes\MemberScope;
use App\Models\Setting;
use App\Season;
use App\SeasonDefinition;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The image shown for each season of each definition on the season panel on Today: a standard tapestry image
 * that ships with the site, or one the member uploads in its place. An upload is cropped square and kept as
 * WebP in the member's folder on the private scans disk, beside their card scans, so it goes when they do.
 */
final class SeasonImageStore
{
    public const DISK = CardImageStore::DISK;

    /**
     * Width and height of a stored image, enough for the panel on a high-density screen.
     */
    public const SIZE = 480;

    private const QUALITY = 85;

    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    /**
     * Crop the upload square and keep it as the signed-in member's image of the definition's season. Returns
     * false when GD cannot read the bytes.
     */
    public function store(SeasonDefinition $definition, Season $season, string $bytes): bool
    {
        $image = WebpImage::decode($bytes);

        if ($image === null) {
            return false;
        }

        $square = WebpImage::scaleTo(WebpImage::cropToRatio($image, 1.0), self::SIZE);

        Storage::disk(self::DISK)->put($this->path($definition, $season), WebpImage::encode($square, self::QUALITY));
        $this->settings->setSeasonImageToken(self::slot($definition, $season), (string) Str::ulid());

        return true;
    }

    /**
     * Take away the member's image of the definition's season, so the panel goes back to the standard one.
     */
    public function remove(SeasonDefinition $definition, Season $season): void
    {
        Storage::disk(self::DISK)->delete($this->path($definition, $season));
        $this->settings->setSeasonImageToken(self::slot($definition, $season), null);
    }

    /**
     * The image to show for the definition's season: the member's own if they have uploaded one, otherwise the
     * standard one.
     */
    public function url(SeasonDefinition $definition, Season $season): string
    {
        return $this->uploadedUrl($definition, $season) ?? self::standardUrl($definition, $season);
    }

    /**
     * Where the member's own image of the definition's season is served from, or null while they have none. The
     * token is in the URL, so a replaced image gets a new URL.
     */
    public function uploadedUrl(SeasonDefinition $definition, Season $season): ?string
    {
        $token = $this->settings->seasonImageToken(self::slot($definition, $season));

        return $token === null ? null : route('seasons.image', [
            'definition' => $definition,
            'season' => $season,
            'v' => $token,
        ]);
    }

    /**
     * Where the signed-in member's image of the definition's season is kept on the scans disk.
     */
    public function path(SeasonDefinition $definition, Season $season): string
    {
        return self::pathFor(MemberScope::currentMemberId(new Setting), $definition, $season);
    }

    /**
     * Where a member's image of a definition's season is kept on the scans disk, e.g. "12/seasons/samhain.webp"
     * or "12/seasons/astronomical-spring.webp".
     */
    public static function pathFor(int $memberId, SeasonDefinition $definition, Season $season): string
    {
        return "{$memberId}/seasons/".self::slot($definition, $season).'.webp';
    }

    /**
     * The standard image of a definition's season, which ships with the site in public/images/seasons.
     */
    public static function standardUrl(SeasonDefinition $definition, Season $season): string
    {
        return asset('images/seasons/'.self::slot($definition, $season).'.webp');
    }

    /**
     * The name an image is kept under, both for a member's upload and for the standard image. Meteorological
     * and Astronomical share their season names, so Astronomical's carry the definition as well;
     * Meteorological's and Celtic's go by the season alone, as they did before each definition had its own
     * images.
     */
    public static function slot(SeasonDefinition $definition, Season $season): string
    {
        return $definition === SeasonDefinition::Astronomical
            ? "{$definition->value}-{$season->value}"
            : $season->value;
    }
}
