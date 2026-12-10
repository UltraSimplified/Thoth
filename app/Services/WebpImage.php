<?php

namespace App\Services;

use GdImage;

/**
 * The GD steps shared by uploaded card scans and season images: read the bytes, crop the centre to a shape,
 * scale to a width and write WebP.
 */
final class WebpImage
{
    /**
     * The image in the bytes, or null when GD cannot read them.
     */
    public static function decode(string $bytes): ?GdImage
    {
        $image = @imagecreatefromstring($bytes);

        return $image === false ? null : $image;
    }

    /**
     * Crop the centre of the image to a width-to-height ratio, dropping whatever falls outside it.
     */
    public static function cropToRatio(GdImage $image, float $ratio): GdImage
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

    public static function scaleTo(GdImage $image, int $width): GdImage
    {
        $scaled = imagescale($image, $width);

        return $scaled === false ? $image : $scaled;
    }

    public static function encode(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }
}
