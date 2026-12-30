<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * "Forgot password" links. The token itself is only ever in the email.
 */
final class PasswordReset extends Model
{
    public const MINUTES = 30;

    /**
     * Make a new link for a user and return its token. Older unused links stop working.
     */
    public static function create(int $userId): string
    {
        static::execute('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [date('Y-m-d H:i:s'), $userId]);

        $token = bin2hex(random_bytes(32));
        static::insert(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + self::MINUTES * 60)],
        );

        return $token;
    }

    /**
     * The user a valid, unused, unexpired token belongs to.
     *
     * @return array<string, mixed>|null
     */
    public static function findUser(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return static::first(
            'SELECT u.* FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND u.is_active = 1',
            [hash('sha256', $token), date('Y-m-d H:i:s')],
        );
    }

    public static function markUsed(string $token): void
    {
        static::execute('UPDATE password_resets SET used_at = ? WHERE token_hash = ?', [date('Y-m-d H:i:s'), hash('sha256', $token)]);
    }

    /**
     * Links sent to this user in the last hour, to stop the form being used to flood an inbox.
     */
    public static function recentCount(int $userId): int
    {
        return (int) (static::first(
            'SELECT COUNT(*) AS n FROM password_resets WHERE user_id = ? AND created_at >= ?',
            [$userId, date('Y-m-d H:i:s', time() - 3600)],
        )['n'] ?? 0);
    }
}
