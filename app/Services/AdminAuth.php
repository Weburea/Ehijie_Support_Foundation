<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\User;
use Core\Session;

/**
 * Admin sign-in in two stages: password, then a 6-digit code sent to the person's
 * email. Only after both is the person signed in. Repeated failures lock the email (and the network
 * address) out for a while. The session ID changes at each stage.
 */
final class AdminAuth
{
    public const MAX_FAILURES_PER_EMAIL = 5;

    public const MAX_FAILURES_PER_IP = 20;

    public const LOCKOUT_MINUTES = 15;

    /** @var array<string, mixed>|false|null Loaded user for this request; false means none. */
    private static array|false|null $user = null;

    /** Hard limit on one sign-in, however active the admin is. */
    private const MAX_SESSION = 12 * 3600;

    private static bool $timedOut = false;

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

    public const CODE_MINUTES = 10;

    public const CODE_TRIES = 5;

    /**
     * Email a new 6-digit sign-in code. Only a hash of it is kept, in the session.
     * Returns false if the email could not be sent.
     *
     * @param array<string, mixed> $user
     */
    public static function sendCode(array $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Session::put('admin_code_hash', self::hashCode($code));
        Session::put('admin_code_expires', time() + self::CODE_MINUTES * 60);
        Session::put('admin_code_tries', 0);
        Session::put('admin_code_sent_at', time());

        $id = Mailer::queue((string) $user['email'], (string) $user['name'], 'Your sign-in code', 'admin-code', [
            'name' => $user['name'],
            'code' => $code,
            'minutes' => self::CODE_MINUTES,
        ]);

        return Mailer::sendDue([$id])['sent'] === 1;
    }

    /**
     * Seconds since the last code was sent.
     */
    public static function secondsSinceCode(): int
    {
        $at = Session::get('admin_code_sent_at');

        return is_int($at) ? time() - $at : PHP_INT_MAX;
    }

    /**
     * True when the code matches, has not expired, and tries remain. Used up on success.
     */
    public static function checkCode(string $code): bool
    {
        $hash = Session::get('admin_code_hash');
        $expires = Session::get('admin_code_expires');
        $tries = (int) Session::get('admin_code_tries', 0);
        $code = preg_replace('/\D+/', '', $code) ?? '';

        if (! is_string($hash) || ! is_int($expires) || $expires < time() || $tries >= self::CODE_TRIES) {
            return false;
        }

        Session::put('admin_code_tries', $tries + 1);
        if (strlen($code) !== 6 || ! hash_equals($hash, self::hashCode($code))) {
            return false;
        }

        Session::forget('admin_code_hash');

        return true;
    }

    private static function hashCode(string $code): string
    {
        return hash_hmac('sha256', 'admin-code|' . $code, (string) config('app.key'));
    }

    public static function completeLogin(int $userId, string $email, string $ip): void
    {
        Session::regenerate();
        foreach (['admin_pending_id', 'admin_pending_at', 'admin_code_hash', 'admin_code_expires', 'admin_code_tries', 'admin_code_sent_at'] as $key) {
            Session::forget($key);
        }
        Session::put('admin_user_id', $userId);
        Session::put('admin_signed_in_at', time());
        Session::put('admin_seen_at', time());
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

        // Signed out after the session lifetime without activity, and after 12 hours in any case.
        $now = time();
        $idle = max(5, (int) config('app.session.lifetime', 120)) * 60;
        if ((int) Session::get('admin_seen_at', 0) < $now - $idle || (int) Session::get('admin_signed_in_at', 0) < $now - self::MAX_SESSION) {
            self::logout();
            self::$timedOut = true;

            return null;
        }
        Session::put('admin_seen_at', $now);

        if (self::$user === null || (self::$user !== false && (int) self::$user['id'] !== $id)) {
            $user = User::find($id);
            self::$user = $user !== null && (int) $user['is_active'] === 1 ? $user : false;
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

    /**
     * True when this request found the admin signed out for being idle too long.
     */
    public static function timedOut(): bool
    {
        $was = self::$timedOut;
        self::$timedOut = false;

        return $was;
    }
}
