<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * People who give. Switched off until online giving starts (FEATURE_DONATIONS).
 * A donor is shown publicly only after ticking a box that is off by default.
 */
final class Donor extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM donors WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $value): ?array
    {
        return static::first('SELECT * FROM donors WHERE email = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM donors')['n'] ?? 0);
    }

    /**
     * A page of donors, newest first, with how many paid gifts each has made.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function page(int $page, int $perPage): array
    {
        $total = (int) (static::first('SELECT COUNT(*) AS n FROM donors')['n'] ?? 0);
        $items = static::select(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM donations x WHERE x.donor_id = d.id AND x.status = \'paid\') AS paid_count
             FROM donors d ORDER BY d.created_at DESC, d.id DESC
             LIMIT ' . self::limit($perPage) . ' OFFSET ' . self::offset($page, $perPage)
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return static::insertRow('donors', $data);
    }

    /**
     * Refresh a returning donor's name and phone. Being shown publicly is only ever
     * switched on by the donor ticking the box, never by this.
     */
    public static function refresh(int $id, string $name, ?string $phone, bool $showPublicly): void
    {
        static::execute(
            'UPDATE donors SET name = ?, phone = COALESCE(?, phone), show_publicly = GREATEST(show_publicly, ?) WHERE id = ?',
            [$name, $phone, $showPublicly ? 1 : 0, $id],
        );
    }

    /**
     * A page of donors for the admin, with their paid gifts and total.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function adminPage(string $query, int $page, int $perPage = 25): array
    {
        $where = '';
        $params = [];
        if ($query !== '') {
            $where = ' WHERE d.name LIKE ? OR d.email LIKE ?';
            $like = '%' . addcslashes($query, '%_\\') . '%';
            $params = [$like, $like];
        }

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM donors d' . $where, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM donations x WHERE x.donor_id = d.id AND x.status = \'paid\') AS paid_count,
                    (SELECT COALESCE(SUM(x.amount), 0) FROM donations x WHERE x.donor_id = d.id AND x.status = \'paid\') AS paid_total
             FROM donors d' . $where . ' ORDER BY d.created_at DESC, d.id DESC
             LIMIT ' . self::limit($perPage) . ' OFFSET ' . self::offset($page, $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    private static function limit(int $perPage): int
    {
        return max(1, min(100, $perPage));
    }

    private static function offset(int $page, int $perPage): int
    {
        return (max(1, $page) - 1) * self::limit($perPage);
    }
}
