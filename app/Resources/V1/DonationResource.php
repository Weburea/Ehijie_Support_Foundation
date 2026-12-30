<?php

declare(strict_types=1);

namespace App\Resources\V1;

/**
 * A donation: amount, date, cause, status and reference. No donor details.
 * The amount is a whole number in the smallest unit, such as kobo.
 */
final class DonationResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        return [
            'reference' => (string) $row['reference'],
            'amount' => (int) $row['amount'],
            'currency' => (string) $row['currency'],
            'frequency' => (string) $row['frequency'],
            'status' => (string) $row['status'],
            'cause' => ! empty($row['program_slug'])
                ? ['slug' => (string) $row['program_slug'], 'title' => (string) $row['program_title']]
                : ['slug' => 'any', 'title' => 'Wherever it is needed most'],
            'created_at' => self::dateTime($row['created_at'] ?? null),
            'paid_at' => self::dateTime($row['paid_at'] ?? null),
        ];
    }
}
