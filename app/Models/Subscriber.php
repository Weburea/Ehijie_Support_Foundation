<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Newsletter subscribers. Confirmed by email before they receive anything.
 */
final class Subscriber extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM subscribers WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $value): ?array
    {
        return static::first('SELECT * FROM subscribers WHERE email = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers')['n'] ?? 0);
    }
}
