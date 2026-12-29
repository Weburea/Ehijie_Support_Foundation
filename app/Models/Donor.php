<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Donors. Switched off until payments go live (FEATURE_DONATIONS=false).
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
}
