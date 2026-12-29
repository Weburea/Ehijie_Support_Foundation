<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class Setting extends Model
{
    /**
     * @return array<string, string> Key => value.
     */
    public static function allValues(): array
    {
        $values = [];
        foreach (static::select('SELECT `key`, value FROM settings ORDER BY sort_order') as $row) {
            $values[$row['key']] = (string) $row['value'];
        }

        return $values;
    }

    /**
     * Settings that still hold dummy values.
     *
     * @return list<array<string, mixed>>
     */
    public static function placeholders(): array
    {
        return static::select('SELECT `key`, label, value FROM settings WHERE is_placeholder = 1 ORDER BY sort_order');
    }

    /**
     * Save a value. A saved value is no longer a placeholder.
     */
    public static function put(string $key, string $value): void
    {
        static::execute('UPDATE settings SET value = ?, is_placeholder = 0 WHERE `key` = ?', [$value, $key]);
    }
}
