<?php

namespace App\Services;

use App\CardImageSize;
use App\Models\Card;
use App\Models\Scopes\MemberScope;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a scan of a card into the two WebP files the app shows: the full image and the thumbnail. Used by the
 * cards:import-images command and by uploads on the card page, so both produce the same files. Each member's
 * scans live in their own folder on the private scans disk.
 */
final class CardImageStore
{
    /**
     * The private disk that holds every member's scans.
     */
    public const DISK = 'scans';

    /**
     * Width to height of a tarot card, used to crop away any border around the scan.
     */
    public const CARD_RATIO = 0.6;

    private const FULL_WIDTH = 800;

    private const THUMBNAIL_WIDTH = 200;

    private const QUALITY = 85;

    public function __construct(
        private readonly MemberDeck $deck,
    ) {}

    /**
     * Crop the scan to the card's proportions and store it as the signed-in member's image of the card. Returns
     * false when GD cannot read the bytes.
     */
    public function storeScan(Card $card, string $bytes, float $ratio = self::CARD_RATIO): bool
    {
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return false;
        }

        $cropped = $this->cropToRatio($image, $ratio);

        $memberId = MemberScope::currentMemberId($card);

        $this->store($this->scaleTo($cropped, self::FULL_WIDTH), self::pathFor($memberId, $card, CardImageSize::Full));
        $this->store($this->scaleTo($cropped, self::THUMBNAIL_WIDTH), self::pathFor($memberId, $card, CardImageSize::Thumbnail));

        $this->deck->recordScan($card);

        return true;
    }

    /**
     * Where a member's scan of a card is kept on the scans disk, e.g. "12/the-aeon.webp" or "12/thumbs/the-aeon.webp".
     */
    public static function pathFor(int $memberId, Card $card, CardImageSize $size): string
    {
        return match ($size) {
            CardImageSize::Full => "{$memberId}/{$card->slug}.webp",
            CardImageSize::Thumbnail => "{$memberId}/thumbs/{$card->slug}.webp",
        };
    }

    /**
     * Crop the centre of the scan to the card's proportions, dropping any border around it.
     */
    private function cropToRatio(\GdImage $image, float $ratio): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width / $height > $ratio) {
            $croppedWidth = (int) round($height * $ratio);
            $croppedHeight = $height;
        } else {
            $croppedWidth = $width;
            $croppedHeight = (int) round($width / $ratio);
        }

        $cropped = imagecrop($image, [
            'x' => (int) (($width - $croppedWidth) / 2),
            'y' => (int) (($height - $croppedHeight) / 2),
            'width' => $croppedWidth,
            'height' => $croppedHeight,
        ]);

        return $cropped === false ? $image : $cropped;
    }

    private function scaleTo(\GdImage $image, int $width): \GdImage
    {
        $scaled = imagescale($image, $width);

        return $scaled === false ? $image : $scaled;
    }

    private function store(\GdImage $image, string $path): void
    {
        ob_start();
        imagewebp($image, null, self::QUALITY);
        $bytes = (string) ob_get_clean();

        Storage::disk(self::DISK)->put($path, $bytes);
    }
}
