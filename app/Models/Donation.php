<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Donations, in the smallest currency unit. Switched off until payments go live.
 */
final class Donation extends Model
{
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
}
