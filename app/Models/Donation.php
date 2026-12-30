<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Gifts. The amount is a whole number in the smallest unit, such as kobo.
 * Switched off until online giving starts (FEATURE_DONATIONS).
 */
final class Donation extends Model
{
    public const STATUSES = ['pending', 'paid', 'failed', 'abandoned', 'refunded'];

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM donations WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByReference(string $value): ?array
    {
        return static::first('SELECT * FROM donations WHERE reference = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM donations')['n'] ?? 0);
    }

    /**
     * A page of donations, newest first, with the program they were for.
     *
     * @param array{status?: string|null, from?: string|null, to?: string|null} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function page(int $page, int $perPage, array $filters = []): array
    {
        $where = [];
        $params = [];
        if (! empty($filters['status'])) {
            $where[] = 'd.status = ?';
            $params[] = $filters['status'];
        }
        if (! empty($filters['from'])) {
            $where[] = 'd.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (! empty($filters['to'])) {
            $where[] = 'd.created_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $perPage = max(1, min(100, $perPage));

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM donations d' . $sqlWhere, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT d.*, p.title AS program_title, p.slug AS program_slug
             FROM donations d LEFT JOIN programs p ON p.id = d.program_id' . $sqlWhere . '
             ORDER BY d.created_at DESC, d.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return static::insertRow('donations', $data);
    }
}
