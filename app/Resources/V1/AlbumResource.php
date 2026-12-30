<?php

declare(strict_types=1);

namespace App\Resources\V1;

final class AlbumResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => self::text($row['description'] ?? null),
            'happened_on' => self::date($row['happened_on'] ?? null),
            'photo_count' => (int) ($row['photo_count'] ?? 0),
            'cover' => self::image($row['cover_id'] ?? null, $media),
            'url' => url('/gallery/' . $row['slug']),
        ];
    }
}
