<?php

declare(strict_types=1);

namespace App\Resources\V1;

use DateTimeImmutable;

/**
 * Turns a database row into API output. Each resource names every field it
 * sends, so a new private column can never leak by accident.
 */
abstract class Resource
{
    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $media Media rows by ID, for images.
     * @return array<string, mixed>
     */
    abstract public static function make(array $row, array $media = []): array;

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<int, array<string, mixed>> $media
     * @return list<array<string, mixed>>
     */
    public static function collection(array $rows, array $media = []): array
    {
        return array_map(static fn (array $row): array => static::make($row, $media), $rows);
    }

    /**
     * "2026-12-18T15:00:00+01:00", or null.
     */
    protected static function dateTime(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? (new DateTimeImmutable($value))->format(DATE_ATOM) : null;
    }

    /**
     * "2026-12-18", or null.
     */
    protected static function date(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? substr($value, 0, 10) : null;
    }

    protected static function text(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * Cleaned HTML from the admin editor, with links made absolute.
     */
    protected static function html(mixed $value): ?string
    {
        $html = is_string($value) ? trim(rich_text($value)) : '';

        return $html !== '' ? $html : null;
    }

    /**
     * An image in every width it was saved in, with its description.
     *
     * @param array<int, array<string, mixed>> $media
     * @return array{url: string, alt: string, width: int, height: int, sizes: list<array{width: int, url: string}>}|null
     */
    protected static function image(mixed $id, array $media): ?array
    {
        $row = $id !== null ? ($media[(int) $id] ?? null) : null;
        if ($row === null || empty($row['sizes'])) {
            return null;
        }

        $widths = $row['sizes'];
        ksort($widths, SORT_NUMERIC);
        $sizes = [];
        foreach ($widths as $width => $path) {
            $sizes[] = ['width' => (int) $width, 'url' => url((string) $path)];
        }

        return [
            'url' => $sizes[array_key_last($sizes)]['url'],
            'alt' => (string) $row['alt_text'],
            'width' => (int) $row['width'],
            'height' => (int) $row['height'],
            'sizes' => $sizes,
        ];
    }
}
