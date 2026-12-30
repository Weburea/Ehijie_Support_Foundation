<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use GdImage;
use RuntimeException;

/**
 * Every image goes through here. It checks the real file type, re-encodes the image
 * through GD (which drops anything hidden inside the file), and saves WebP copies in
 * several widths under public/uploads. The original is kept in storage/uploads.
 *
 * Moving images to another host later means changing this class only.
 */
final class ImageUploader
{
    public const WIDTHS = [480, 960, 1600, 2400];

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const MAX_BYTES = 15 * 1024 * 1024;

    private const MAX_PIXELS = 40_000_000;

    /** WebP quality: 72 keeps faces and printed text clean at about a fifth less data than 80. */
    private const QUALITY = 72;

    /**
     * Store an image file and return the new media ID.
     */
    public static function store(string $file, string $originalName, string $altText, string $focus = 'center', ?int $userId = null): int
    {
        if (! is_file($file) || filesize($file) === 0) {
            throw new RuntimeException('The file is empty or missing.');
        }
        if (filesize($file) > self::MAX_BYTES) {
            throw new RuntimeException('Images must be 15MB or smaller.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        if (! isset(self::TYPES[$mime])) {
            throw new RuntimeException('Only JPEG, PNG and WebP images can be uploaded.');
        }

        $info = getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('The image could not be read, or it is too large.');
        }

        $image = self::load($file, $mime);
        $width = imagesx($image);
        $height = imagesy($image);

        $name = date('Y/m') . '/' . bin2hex(random_bytes(8));
        $publicDir = base_path('public/uploads/' . dirname($name));
        $originalDir = base_path('storage/uploads/' . dirname($name));
        foreach ([$publicDir, $originalDir] as $dir) {
            if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException('Could not create the upload folder.');
            }
        }

        copy($file, base_path('storage/uploads/' . $name . '.' . self::TYPES[$mime]));

        $sizes = [];
        $total = 0;
        foreach (self::widthsFor($width) as $target) {
            $path = 'uploads/' . $name . '-' . $target . '.webp';
            $copy = $target === $width ? $image : self::resize($image, $target);
            imagewebp($copy, base_path('public/' . $path), self::QUALITY);
            $sizes[$target] = $path;
            $total += (int) filesize(base_path('public/' . $path));
        }

        return Media::create([
            'path' => end($sizes),
            'original_name' => $originalName,
            'mime_type' => 'image/webp',
            'width' => $width,
            'height' => $height,
            'size_bytes' => $total,
            'sizes' => $sizes,
            'alt_text' => $altText,
            'focus' => in_array($focus, ['center', 'top', 'bottom', 'left', 'right'], true) ? $focus : 'center',
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Make an image's WebP copies again from the original kept in storage/uploads,
     * at the current quality, under the same addresses. Returns the new total size,
     * or null when the original is missing.
     *
     * @param array<string, mixed> $media A media row with decoded "sizes".
     */
    public static function regenerate(array $media): ?int
    {
        $sizes = (array) ($media['sizes'] ?? []);
        $first = (string) reset($sizes);
        if (! preg_match('#^uploads/(.+)-\d+\.webp$#', $first, $m)) {
            return null;
        }
        $originals = glob(base_path('storage/uploads/' . $m[1] . '.*')) ?: [];
        if ($originals === []) {
            return null;
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($originals[0]);
        if (! isset(self::TYPES[$mime])) {
            return null;
        }
        $image = self::load($originals[0], $mime);

        $total = 0;
        foreach ($sizes as $target => $path) {
            $copy = (int) $target >= imagesx($image) ? $image : self::resize($image, (int) $target);
            imagewebp($copy, base_path('public/' . $path), self::QUALITY);
            $total += (int) filesize(base_path('public/' . $path));
        }

        return $total;
    }

    /**
     * The standard widths smaller than the image, plus the image's own width when it is
     * not one of them. A small image is never enlarged.
     *
     * @return list<int>
     */
    public static function widthsFor(int $width): array
    {
        $widths = array_values(array_filter(self::WIDTHS, static fn (int $w): bool => $w < $width));
        $widths[] = min($width, max(self::WIDTHS));

        return array_values(array_unique($widths));
    }

    private static function load(string $file, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file),
            'image/png' => @imagecreatefrompng($file),
            'image/webp' => @imagecreatefromwebp($file),
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('The image could not be read.');
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $image = self::orient($image, (int) (@exif_read_data($file)['Orientation'] ?? 1));
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * Turn phone photos the right way up.
     */
    private static function orient(GdImage $image, int $orientation): GdImage
    {
        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private static function resize(GdImage $image, int $width): GdImage
    {
        $height = (int) round(imagesy($image) * $width / imagesx($image));
        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $copy;
    }
}
