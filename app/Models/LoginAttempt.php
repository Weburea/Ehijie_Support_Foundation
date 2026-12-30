<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Every admin sign-in attempt, used to lock out repeated guessing.
 */
final class LoginAttempt extends Model
{
    public static function record(string $email, string $ip, bool $succeeded): void
    {
        static::execute(
            'INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at) VALUES (?, ?, ?, ?)',
            [mb_strtolower(trim($email)), $ip, (int) $succeeded, date('Y-m-d H:i:s')],
        );
    }

    /**
     * Failed attempts since the last success, within the window.
     */
    public static function recentFailuresForEmail(string $email, int $minutes): int
    {
        return (int) (static::first(
            'SELECT COUNT(*) AS n FROM login_attempts
             WHERE email = ? AND succeeded = 0 AND attempted_at >= ?
               AND attempted_at > COALESCE((SELECT MAX(attempted_at) FROM login_attempts WHERE email = ? AND succeeded = 1), \'1970-01-01\')',
            [mb_strtolower(trim($email)), date('Y-m-d H:i:s', time() - $minutes * 60), mb_strtolower(trim($email))],
        )['n'] ?? 0);
    }

    public static function recentFailuresForIp(string $ip, int $minutes): int
    {
        return (int) (static::first(
            'SELECT COUNT(*) AS n FROM login_attempts WHERE ip_address = ? AND succeeded = 0 AND attempted_at >= ?',
            [$ip, date('Y-m-d H:i:s', time() - $minutes * 60)],
        )['n'] ?? 0);
    }
}
