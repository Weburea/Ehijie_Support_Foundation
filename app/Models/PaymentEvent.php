<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Gateway events, each stored once by its unique key. Switched off until payments go live.
 */
final class PaymentEvent extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM payment_events WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByKey(string $value): ?array
    {
        return static::first('SELECT * FROM payment_events WHERE event_key = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM payment_events')['n'] ?? 0);
    }

    /**
     * Store an event once. Returns its ID, or null when this event was already stored.
     *
     * @param array<string, mixed> $payload
     */
    public static function record(string $gateway, string $key, string $type, array $payload): ?int
    {
        $stored = static::execute(
            'INSERT IGNORE INTO payment_events (gateway, event_key, type, payload) VALUES (?, ?, ?, ?)',
            [$gateway, $key, $type, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
        );

        return $stored === 1 ? (int) (self::findByKey($key)['id'] ?? 0) : null;
    }

    public static function markProcessed(int $id): void
    {
        static::execute('UPDATE payment_events SET processed_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }
}
