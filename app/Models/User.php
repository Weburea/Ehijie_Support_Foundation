<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Admin accounts. Roles: owner (everything), editor (content and gallery),
 * support (inbox and registrations).
 */
final class User extends Model
{
    public const ROLES = [
        'owner' => 'Owner',
        'editor' => 'Editor',
        'support' => 'Support',
    ];

    public const ROLE_HINTS = [
        'owner' => 'Everything, including users, settings and donations.',
        'editor' => 'Content, pages and the gallery.',
        'support' => 'The inbox, subscribers and event registrations.',
    ];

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
    public static function findByEmail(string $email): ?array
    {
        return static::first('SELECT * FROM users WHERE email = ? LIMIT 1', [mb_strtolower(trim($email))]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return static::select('SELECT * FROM users ORDER BY FIELD(role, \'owner\', \'editor\', \'support\'), name');
    }

    public static function create(string $name, string $email, string $password, string $role): int
    {
        return static::insert(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
            [$name, mb_strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT), $role],
        );
    }

    public static function updateDetails(int $id, string $name, string $email, string $role, bool $active): void
    {
        static::execute(
            'UPDATE users SET name = ?, email = ?, role = ?, is_active = ? WHERE id = ?',
            [$name, mb_strtolower(trim($email)), $role, (int) $active, $id],
        );
    }

    public static function setPassword(int $id, string $password): void
    {
        static::execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function touchLogin(int $id): void
    {
        static::execute('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function countActiveOwners(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM users WHERE role = \'owner\' AND is_active = 1')['n'] ?? 0);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM users')['n'] ?? 0);
    }
}
