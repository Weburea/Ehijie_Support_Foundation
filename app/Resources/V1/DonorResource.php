<?php

declare(strict_types=1);

namespace App\Resources\V1;

/**
 * A donor record, for the foundation's own systems. Needs a token with donors:read.
 */
final class DonorResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'phone' => self::text($row['phone'] ?? null),
            'country' => self::text($row['country'] ?? null),
            'show_publicly' => (bool) $row['show_publicly'],
            'paid_donations' => (int) ($row['paid_count'] ?? 0),
            'consented_at' => self::dateTime($row['consented_at'] ?? null),
            'created_at' => self::dateTime($row['created_at'] ?? null),
        ];
    }
}
