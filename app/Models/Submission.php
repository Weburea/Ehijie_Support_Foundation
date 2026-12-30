<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Contact, volunteer, partner and giving-interest entries, separated by type.
 * The form-specific answers are stored as JSON in "payload".
 */
final class Submission extends Model
{
    public const TYPES = ['contact', 'volunteer', 'partner', 'give'];

    /**
     * @param array<string, mixed> $payload
     */
    public static function create(string $type, string $name, ?string $email, ?string $phone, array $payload): int
    {
        return static::insert(
            'INSERT INTO submissions (type, name, email, phone, payload, consented_at) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $type,
                $name,
                $email,
                $phone,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                date('Y-m-d H:i:s'),
            ],
        );
    }

    /**
     * The same entry sent again within a few minutes, if there is one.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    public static function recentDuplicate(string $type, ?string $email, array $payload, int $minutes = 30): ?array
    {
        return static::first(
            'SELECT * FROM submissions WHERE type = ? AND email <=> ? AND payload = ? AND created_at >= ? LIMIT 1',
            [
                $type,
                $email,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                date('Y-m-d H:i:s', time() - $minutes * 60),
            ],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM submissions WHERE id = ?', [$id]);
    }

    public static function count(?string $type = null): int
    {
        $row = $type === null
            ? static::first('SELECT COUNT(*) AS n FROM submissions')
            : static::first('SELECT COUNT(*) AS n FROM submissions WHERE type = ?', [$type]);

        return (int) ($row['n'] ?? 0);
    }

    public static function countNew(string $type): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM submissions WHERE type = ? AND status = \'new\'', [$type])['n'] ?? 0);
    }

    /**
     * The newest entries of every type.
     *
     * @return list<array<string, mixed>>
     */
    public static function latest(int $limit = 6): array
    {
        return static::select('SELECT * FROM submissions WHERE status <> \'spam\' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit));
    }
}
