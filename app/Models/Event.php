<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Times are compared with PHP's clock (Africa/Lagos), not the database server's.
 */
final class Event extends Model
{
    use Crud;

    public const TABLE = 'events';

    public const SEARCH = 'title';

    private const COLUMNS = 'e.*, p.title AS program_title, p.slug AS program_slug';

    /**
     * Scheduled or postponed events that have not started yet, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function upcoming(int $limit = 20): array
    {
        return static::select(
            'SELECT ' . self::COLUMNS . ' FROM events e LEFT JOIN programs p ON p.id = e.program_id
             WHERE e.is_published = 1 AND e.status IN (\'scheduled\', \'postponed\') AND e.starts_at >= ?
             ORDER BY e.starts_at LIMIT ' . max(1, $limit),
            [self::now()],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function next(): ?array
    {
        return self::upcoming(1)[0] ?? null;
    }

    /**
     * Events that have happened, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public static function past(int $limit = 50): array
    {
        return static::select(
            'SELECT ' . self::COLUMNS . ' FROM events e LEFT JOIN programs p ON p.id = e.program_id
             WHERE e.is_published = 1 AND e.status <> \'cancelled\' AND (e.status = \'completed\' OR e.starts_at < ?)
             ORDER BY e.starts_at DESC LIMIT ' . max(1, $limit),
            [self::now()],
        );
    }

    /**
     * A page of published events for the API: "upcoming" (soonest first),
     * "past" (newest first), or all of them (newest first) when $when is null.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function apiPage(?string $when, int $page, int $perPage): array
    {
        [$where, $order, $params] = match ($when) {
            'upcoming' => ['e.status IN (\'scheduled\', \'postponed\') AND e.starts_at >= ?', 'e.starts_at', [self::now()]],
            'past' => ['e.status <> \'cancelled\' AND (e.status = \'completed\' OR e.starts_at < ?)', 'e.starts_at DESC', [self::now()]],
            default => ['1 = 1', 'e.starts_at DESC', []],
        };
        $perPage = max(1, min(100, $perPage));

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM events e WHERE e.is_published = 1 AND ' . $where, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT ' . self::COLUMNS . ' FROM events e LEFT JOIN programs p ON p.id = e.program_id
             WHERE e.is_published = 1 AND ' . $where . ' ORDER BY ' . $order . ', e.id
             LIMIT ' . $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function latestPast(): ?array
    {
        return self::past(1)[0] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return static::first(
            'SELECT ' . self::COLUMNS . ' FROM events e LEFT JOIN programs p ON p.id = e.program_id
             WHERE e.slug = ? AND e.is_published = 1',
            [$slug],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedById(int $id): ?array
    {
        return static::first(
            'SELECT ' . self::COLUMNS . ' FROM events e LEFT JOIN programs p ON p.id = e.program_id
             WHERE e.id = ? AND e.is_published = 1',
            [$id],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function forProgram(int $programId): array
    {
        return static::select(
            'SELECT * FROM events WHERE program_id = ? AND is_published = 1 ORDER BY starts_at DESC',
            [$programId],
        );
    }

    public static function setImage(string $slug, int $mediaId): void
    {
        static::execute('UPDATE events SET image_id = ? WHERE slug = ?', [$mediaId, $slug]);
    }

    private static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Every published event's address and last change, for the sitemap.
     *
     * @return list<array{slug: string, updated_at: ?string, created_at: string}>
     */
    public static function forSitemap(): array
    {
        return static::select('SELECT slug, updated_at, created_at FROM events WHERE is_published = 1 ORDER BY starts_at DESC');
    }
}
