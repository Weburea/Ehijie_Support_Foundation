<?php

declare(strict_types=1);

namespace App\Resources\V1;

final class PostResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'excerpt' => self::text($row['excerpt'] ?? null),
            'body' => self::html($row['body'] ?? null),
            'published_at' => self::dateTime($row['published_at'] ?? null),
            'category' => ! empty($row['category_slug']) ? ['slug' => (string) $row['category_slug'], 'name' => (string) $row['category_name']] : null,
            'author' => self::text($row['author_name'] ?? null),
            'image' => self::image($row['image_id'] ?? null, $media),
            'url' => url('/news/' . $row['slug']),
        ];
    }
}
