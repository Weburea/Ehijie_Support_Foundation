<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\User;
use Core\Session;

/**
 * Admin sign-in in two stages: password, then a two-factor code. Only after both
 * is the person signed in. Repeated failures lock the email (and the network
 * address) out for a while. The session ID changes at each stage.
 */
final class AdminAuth
{
    public const MAX_FAILURES_PER_EMAIL = 5;

    public const MAX_FAILURES_PER_IP = 20;

    public const LOCKOUT_MINUTES = 15;

    /** @var array<string, mixed>|false|null Loaded user for this request; false means none. */
    private static array|false|null $user = null;

    public static function isLockedOut(string $email, string $ip): bool
    {
        return LoginAttempt::recentFailuresForEmail($email, self::LOCKOUT_MINUTES) >= self::MAX_FAILURES_PER_EMAIL
            || LoginAttempt::recentFailuresForIp($ip, self::LOCKOUT_MINUTES) >= self::MAX_FAILURES_PER_IP;
    }

    /**
     * Check an email and password. Returns the user, or null. Every attempt is recorded.
     *
     * @return array<string, mixed>|null
     */
    public static function checkPassword(string $email, string $password, string $ip): ?array
    {
        $user = User::findByEmail($email);

        // Check a hash even when there is no such user, so the time taken does not tell.
        $hash = $user['password_hash'] ?? '$2y$10$5mVEXIoqI9BIPGVM0gauzOMJIicfZgf4718JAIU0kTFIlef2QGEl.';
        $ok = password_verify($password, (string) $hash) && $user !== null && (int) $user['is_active'] === 1;

        if (! $ok) {
            LoginAttempt::record($email, $ip, false);

            return null;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            User::setPassword((int) $user['id'], $password);
        }

        return $user;
    }

    /**
     * The password was right: remember who is signing in, until the code is checked.
     */
    public static function startTwoFactor(int $userId): void
    {
        Session::regenerate();
        Session::forget('admin_user_id');
        Session::put('admin_pending_id', $userId);
        Session::put('admin_pending_at', time());
        self::$user = null;
    }

    /**
     * The person waiting for the code step, if the password was given in the last 10 minutes.
     *
     * @return array<string, mixed>|null
     */
    public static function pendingUser(): ?array
    {
        $id = Session::get('admin_pending_id');
        $at = Session::get('admin_pending_at');

        if (! is_int($id) || ! is_int($at) || time() - $at > 600) {
            return null;
        }

        $user = User::find($id);

        return $user !== null && (int) $user['is_active'] === 1 ? $user : null;
    }

    public static function completeLogin(int $userId, string $email, string $ip): void
    {
        Session::regenerate();
        Session::forget('admin_pending_id');
        Session::forget('admin_pending_at');
        Session::put('admin_user_id', $userId);
        User::touchLogin($userId);
        LoginAttempt::record($email, $ip, true);
        self::$user = null;
    }

    /**
     * The signed-in admin, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        $id = Session::get('admin_user_id');
        if (! is_int($id)) {
            return null;
        }

        if (self::$user === null || (self::$user !== false && (int) self::$user['id'] !== $id)) {
            $user = User::find($id);
            self::$user = $user !== null && (int) $user['is_active'] === 1 && $user['two_factor_confirmed_at'] !== null ? $user : false;
        }

        return self::$user === false ? null : self::$user;
    }

    /**
     * @param list<string> $roles
     */
    public static function hasRole(array $roles): bool
    {
        $user = self::user();

        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function logout(): void
    {
        Session::invalidate();
        self::$user = null;
    }
}
