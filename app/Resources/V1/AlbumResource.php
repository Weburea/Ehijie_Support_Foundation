<?php

declare(strict_types=1);

namespace App\Resources\V1;

/**
 * A photo album. As on the timeline, "date_precision" says how much of
 * "happened_on" is known and "date_label" is the date as the website shows it.
 */
final class AlbumResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        $precision = (string) ($row['date_precision'] ?? 'month');

        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => self::text($row['description'] ?? null),
            'happened_on' => self::date($row['happened_on'] ?? null),
            'date_precision' => $precision,
            'date_label' => known_date($row['happened_on'] ?? null, $precision),
            'photo_count' => (int) ($row['photo_count'] ?? 0),
            'cover' => self::image($row['cover_id'] ?? null, $media),
            'url' => url('/gallery/' . $row['slug']),
        ];
    }
}
