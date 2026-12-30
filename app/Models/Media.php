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
        foreach (static::select('SELECT * FROM media WHERE id IN (' . $placeholders . ')', $ids) as $row) {
            $found[(int) $row['id']] = self::decode($row);
        }

        return $found;
    }

    /**
     * Newest first.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function paginate(int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $total = (int) (static::first('SELECT COUNT(*) AS n FROM media')['n'] ?? 0);
        $items = array_map(
            static fn (array $row): array => self::decode($row),
            static::select('SELECT * FROM media ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)),
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByOriginalName(string $name): ?array
    {
        $media = static::first('SELECT * FROM media WHERE original_name = ? ORDER BY id LIMIT 1', [$name]);

        return $media === null ? null : self::decode($media);
    }

    /**
     * @param array{path: string, original_name: string, mime_type: string, width: int, height: int, size_bytes: int, sizes: array<int, string>, alt_text: string, focus: string, uploaded_by: ?int} $data
     */
    public static function create(array $data): int
    {
        return static::insert(
            'INSERT INTO media (path, original_name, mime_type, width, height, size_bytes, sizes, alt_text, focus, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['path'],
                $data['original_name'],
                $data['mime_type'],
                $data['width'],
                $data['height'],
                $data['size_bytes'],
                json_encode($data['sizes'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                $data['alt_text'],
                $data['focus'],
                $data['uploaded_by'],
            ],
        );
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

    /**
     * The newest photos, for the photo pickers.
     *
     * @return list<array<string, mixed>>
     */
    public static function recent(int $limit = 150): array
    {
        return array_map(
            static fn (array $row): array => self::decode($row),
            static::select('SELECT * FROM media ORDER BY id DESC LIMIT ' . max(1, min(500, $limit))),
        );
    }

    public static function updateDetails(int $id, string $altText, string $focus): void
    {
        static::execute('UPDATE media SET alt_text = ?, focus = ? WHERE id = ?', [$altText, $focus, $id]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM media')['n'] ?? 0);
    }

    public static function setSizeBytes(int $id, int $bytes): void
    {
        static::execute('UPDATE media SET size_bytes = ? WHERE id = ?', [$bytes, $id]);
    }

    /**
     * Every image, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return array_map(static fn (array $row): array => self::decode($row), static::select('SELECT * FROM media ORDER BY id'));
    }
}
