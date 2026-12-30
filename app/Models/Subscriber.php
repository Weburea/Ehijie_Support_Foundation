<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Newsletter subscribers. Nobody receives news until they confirm by email.
 */
final class Subscriber extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return static::first('SELECT * FROM subscribers WHERE email = ? LIMIT 1', [mb_strtolower($email)]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return static::first('SELECT * FROM subscribers WHERE token = ? LIMIT 1', [$token]);
    }

    /**
     * Add a new, unconfirmed subscriber and return the confirmation token.
     */
    public static function create(string $email, ?string $name, string $source): string
    {
        $token = bin2hex(random_bytes(32));

        static::insert(
            'INSERT INTO subscribers (email, name, token, source, consented_at) VALUES (?, ?, ?, ?, ?)',
            [mb_strtolower($email), $name, $token, $source, date('Y-m-d H:i:s')],
        );

        return $token;
    }

    /**
     * Someone who left asks to join again: they must confirm again, with a new token.
     */
    public static function restart(int $id, ?string $name): string
    {
        $token = bin2hex(random_bytes(32));

        static::execute(
            'UPDATE subscribers SET token = ?, name = COALESCE(?, name), consented_at = ?, confirmed_at = NULL, unsubscribed_at = NULL WHERE id = ?',
            [$token, $name, date('Y-m-d H:i:s'), $id],
        );

        return $token;
    }

    public static function confirm(int $id): void
    {
        static::execute('UPDATE subscribers SET confirmed_at = COALESCE(confirmed_at, ?), unsubscribed_at = NULL WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function unsubscribe(int $id): void
    {
        static::execute('UPDATE subscribers SET unsubscribed_at = COALESCE(unsubscribed_at, ?) WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers')['n'] ?? 0);
    }

    public static function countConfirmed(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers WHERE confirmed_at IS NOT NULL AND unsubscribed_at IS NULL')['n'] ?? 0);
    }
}
