<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Event sign-ups. Switched off until FEATURE_EVENT_REGISTRATION is true.
 */
final class EventRegistration extends Model
{
    public static function create(int $eventId, string $name, ?string $email, ?string $phone, int $guests): int
    {
        return static::insert(
            'INSERT INTO event_registrations (event_id, name, email, phone, guests, consented_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$eventId, $name, $email, $phone, $guests, date('Y-m-d H:i:s')],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findFor(int $eventId, string $email): ?array
    {
        return static::first('SELECT * FROM event_registrations WHERE event_id = ? AND email = ? LIMIT 1', [$eventId, $email]);
    }

    /**
     * Places taken, counting guests.
     */
    public static function placesTaken(int $eventId): int
    {
        return (int) (static::first('SELECT COALESCE(SUM(guests), 0) AS n FROM event_registrations WHERE event_id = ?', [$eventId])['n'] ?? 0);
    }

    public static function count(int $eventId): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM event_registrations WHERE event_id = ?', [$eventId])['n'] ?? 0);
    }
}
