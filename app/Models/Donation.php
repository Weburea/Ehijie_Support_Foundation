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

    /**
     * Mark a donation paid. Returns false when it was already paid, so a payment
     * reported twice is counted once.
     */
    public static function markPaid(int $id, string $paidAt): bool
    {
        return static::execute(
            'UPDATE donations SET status = \'paid\', paid_at = ? WHERE id = ? AND status <> \'paid\'',
            [$paidAt, $id],
        ) === 1;
    }

    /**
     * Record that a pending donation failed or was abandoned. A paid one is never changed here.
     */
    public static function markUnpaid(int $id, string $status): bool
    {
        return in_array($status, ['failed', 'abandoned'], true) && static::execute(
            'UPDATE donations SET status = ? WHERE id = ? AND status = \'pending\'',
            [$status, $id],
        ) === 1;
    }

    /**
     * A donation with its donor and cause, for the admin.
     *
     * @return array<string, mixed>|null
     */
    public static function findWithDonor(int $id): ?array
    {
        return static::first(
            'SELECT d.*, o.name AS donor_name, o.email AS donor_email, p.title AS program_title, p.slug AS program_slug
             FROM donations d JOIN donors o ON o.id = d.donor_id LEFT JOIN programs p ON p.id = d.program_id
             WHERE d.id = ?',
            [$id],
        );
    }

    /**
     * A page of donations for the admin, newest first, searched by reference, name or email.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function adminPage(?string $status, string $query, int $page, int $perPage = 25): array
    {
        $where = [];
        $params = [];
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }
        if ($query !== '') {
            $where[] = '(d.reference LIKE ? OR o.name LIKE ? OR o.email LIKE ?)';
            $like = '%' . addcslashes($query, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $from = ' FROM donations d JOIN donors o ON o.id = d.donor_id LEFT JOIN programs p ON p.id = d.program_id';
        $perPage = max(1, min(100, $perPage));

        $total = (int) (static::first('SELECT COUNT(*) AS n' . $from . $sqlWhere, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT d.*, o.name AS donor_name, o.email AS donor_email, p.title AS program_title' . $from . $sqlWhere . '
             ORDER BY d.created_at DESC, d.id DESC LIMIT ' . $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @return array<string, int> Status => count.
     */
    public static function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach (static::select('SELECT status, COUNT(*) AS n FROM donations GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['n'];
        }

        return $counts;
    }

    /**
     * Money received, by currency, in the smallest unit.
     *
     * @return array<string, int>
     */
    public static function paidTotals(): array
    {
        $totals = [];
        foreach (static::select('SELECT currency, SUM(amount) AS total FROM donations WHERE status = \'paid\' GROUP BY currency') as $row) {
            $totals[(string) $row['currency']] = (int) $row['total'];
        }

        return $totals;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function forDonor(int $donorId): array
    {
        return static::select(
            'SELECT d.*, p.title AS program_title FROM donations d LEFT JOIN programs p ON p.id = d.program_id
             WHERE d.donor_id = ? ORDER BY d.created_at DESC, d.id DESC',
            [$donorId],
        );
    }
}
