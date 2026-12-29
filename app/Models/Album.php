<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class Album extends Model
{
    /**
     * Published albums with their photo count, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        return static::select(
            'SELECT a.*, COUNT(ap.id) AS photo_count FROM albums a
             LEFT JOIN album_photos ap ON ap.album_id = a.id
             WHERE a.is_published = 1
             GROUP BY a.id ORDER BY a.happened_on DESC, a.sort_order'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return static::first('SELECT * FROM albums WHERE slug = ? AND is_published = 1', [$slug]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function forEvent(int $eventId): ?array
    {
        return static::first('SELECT * FROM albums WHERE event_id = ? AND is_published = 1 LIMIT 1', [$eventId]);
    }

    /**
     * The album's photos in order, joined with their media rows.
     *
     * @return list<array<string, mixed>>
     */
    public static function photos(int $albumId, ?int $limit = null): array
    {
        $sql = 'SELECT m.*, ap.caption FROM album_photos ap JOIN media m ON m.id = ap.media_id
                WHERE ap.album_id = ? ORDER BY ap.sort_order, ap.id';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return array_map(static function (array $row): array {
            $row['sizes'] = json_decode((string) ($row['sizes'] ?? ''), true) ?: [];

            return $row;
        }, static::select($sql, [$albumId]));
    }

    /**
     * Photos for the Home gallery strip, taking turns between albums (newest album first)
     * so one outreach does not fill the whole strip.
     *
     * @param list<int> $except Media IDs already shown elsewhere on the page.
     * @return list<array<string, mixed>>
     */
    public static function recentPhotos(int $limit = 6, array $except = []): array
    {
        $except = array_values(array_map('intval', array_filter($except))) ?: [0];
        $placeholders = implode(', ', array_fill(0, count($except), '?'));

        return array_map(static function (array $row): array {
            $row['sizes'] = json_decode((string) ($row['sizes'] ?? ''), true) ?: [];

            return $row;
        }, static::select(
            'SELECT * FROM (
                SELECT m.*, ap.caption, a.slug AS album_slug, a.title AS album_title, a.happened_on AS album_date,
                       ROW_NUMBER() OVER (PARTITION BY a.id ORDER BY ap.sort_order, ap.id) AS turn
                FROM album_photos ap JOIN media m ON m.id = ap.media_id JOIN albums a ON a.id = ap.album_id
                WHERE a.is_published = 1 AND m.id NOT IN (' . $placeholders . ')
             ) photos
             ORDER BY turn, album_date DESC LIMIT ' . max(1, $limit),
            $except,
        ));
    }

    /**
     * Add a photo at the end of the album. Adding the same photo twice does nothing.
     */
    public static function addPhoto(int $albumId, int $mediaId, ?string $caption = null): void
    {
        static::execute(
            'INSERT IGNORE INTO album_photos (album_id, media_id, caption, sort_order)
             SELECT ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM album_photos WHERE album_id = ?',
            [$albumId, $mediaId, $caption, $albumId],
        );
    }

    public static function setCover(int $albumId, int $mediaId): void
    {
        static::execute('UPDATE albums SET cover_id = ? WHERE id = ?', [$mediaId, $albumId]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function videos(int $albumId): array
    {
        return static::select('SELECT * FROM videos WHERE album_id = ? ORDER BY sort_order, id', [$albumId]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function featuredVideo(): ?array
    {
        return static::first('SELECT * FROM videos WHERE is_featured = 1 ORDER BY sort_order, id LIMIT 1');
    }
}
