<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * API tokens. Only a SHA-256 hash of each token is stored.
 */
final class ApiToken extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM api_tokens WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByHash(string $value): ?array
    {
        return static::first('SELECT * FROM api_tokens WHERE token_hash = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM api_tokens')['n'] ?? 0);
    }
}
