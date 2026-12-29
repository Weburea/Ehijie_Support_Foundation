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
}
