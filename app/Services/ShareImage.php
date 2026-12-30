<?php

declare(strict_types=1);

namespace App\Services;

use GdImage;
use Throwable;

/**
 * Link previews on WhatsApp, Facebook, LinkedIn and X use a 1200 × 630 JPEG.
 * The first time a photo is shared, a copy is cut to that shape (keeping its
 * focus point in view) and saved under public/uploads/share; later shares reuse it.
 */
final class ShareImage
{
    private const WIDTH = 1200;

    private const HEIGHT = 630;

    /**
     * The site-wide image, used when a page has no photo of its own.
     *
     * @return array{url: string, width: int, height: int, alt: string}
     */
    public static function fallback(): array
    {
        return [
            'url' => asset('assets/brand/share.jpg'),
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'alt' => 'The Ehijie Ebhodaghe Love Support Foundation logo on a green African wax-print pattern',
        ];
    }

    /**
     * A share copy of an uploaded photo, or null if it cannot be made.
     *
     * @param array<string, mixed>|null $media A media row with decoded "sizes".
     * @return array{url: string, width: int, height: int, alt: string}|null
     */
    public static function fromMedia(?array $media): ?array
    {
        if ($media === null || empty($media['sizes']) || ! is_array($media['sizes'])) {
            return null;
        }

        $sizes = $media['sizes'];
        krsort($sizes, SORT_NUMERIC);
        $source = (string) reset($sizes);
        $sourceFile = base_path('public/' . ltrim($source, '/'));
        if (! is_file($sourceFile)) {
            return null;
        }

        $focus = (string) ($media['focus'] ?? 'center');
        $name = 'uploads/share/' . (int) $media['id'] . '-' . substr(sha1($source . '|' . $focus . '|' . ($media['updated_at'] ?? '')), 0, 10) . '.jpg';
        $target = base_path('public/' . $name);

        if (! is_file($target) && ! self::make($sourceFile, $target, $focus)) {
            return null;
        }

        $size = @getimagesize($target);

        return [
            'url' => url($name),
            'width' => (int) ($size[0] ?? self::WIDTH),
            'height' => (int) ($size[1] ?? self::HEIGHT),
            'alt' => (string) ($media['alt_text'] ?? ''),
        ];
    }

    private static function make(string $sourceFile, string $target, string $focus): bool
    {
        try {
            $image = self::open($sourceFile);
            if ($image === null) {
                return false;
            }

            $sw = imagesx($image);
            $sh = imagesy($image);
            $ratio = self::WIDTH / self::HEIGHT;

            // The largest box of the right shape, placed by the focus point.
            if ($sw / $sh > $ratio) {
                $cw = (int) round($sh * $ratio);
                $ch = $sh;
                $x = match ($focus) {
                    'left' => 0,
                    'right' => $sw - $cw,
                    default => (int) (($sw - $cw) / 2),
                };
                $y = 0;
            } else {
                $cw = $sw;
                $ch = (int) round($sw / $ratio);
                $x = 0;
                $y = match ($focus) {
                    'top' => 0,
                    'bottom' => $sh - $ch,
                    default => (int) (($sh - $ch) / 2),
                };
            }

            $w = min(self::WIDTH, $cw);
            $h = (int) round($w / $ratio);
            $out = imagecreatetruecolor($w, $h);
            imagecopyresampled($out, $image, 0, 0, $x, $y, $w, $h, $cw, $ch);

            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }

            return imagejpeg($out, $target, 82);
        } catch (Throwable $e) {
            \Core\ErrorHandler::log($e);

            return false;
        }
    }

    private static function open(string $file): ?GdImage
    {
        $image = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'webp' => @imagecreatefromwebp($file),
            'jpg', 'jpeg' => @imagecreatefromjpeg($file),
            'png' => @imagecreatefrompng($file),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }
}
