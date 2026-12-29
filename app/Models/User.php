<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Admin accounts. Roles: owner, editor, support.
 */
final class User extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $value): ?array
    {
        return static::first('SELECT * FROM users WHERE email = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM users')['n'] ?? 0);
    }
}
