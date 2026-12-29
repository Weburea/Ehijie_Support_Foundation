<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Uploaded images. "sizes" maps a width to the path of that WebP copy.
 */
final class Media extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(?int $id): ?array
    {
        if ($id === null) {
            return null;
        }

        $media = static::first('SELECT * FROM media WHERE id = ?', [$id]);

        return $media === null ? null : self::decode($media);
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<string, mixed>> Keyed by ID.
     */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $found = [];
        foreach (static::select("SELECT * FROM media WHERE id IN ({$placeholders})", $ids) as $row) {
            $found[(int) $row['id']] = self::decode($row);
        }

        return $found;
    }

    /**
     * @param array<string, mixed> $media
     * @return array<string, mixed>
     */
    private static function decode(array $media): array
    {
        $media['sizes'] = json_decode((string) ($media['sizes'] ?? ''), true) ?: [];

        return $media;
    }
}
