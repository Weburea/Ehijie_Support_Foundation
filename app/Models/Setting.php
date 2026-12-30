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
     * Settings that must hold real values before launch: those that started as dummies.
     * Contact and social groups, plus the registration line.
     */
    public static function countLaunchItems(): int
    {
        return (int) (static::first(
            'SELECT COUNT(*) AS n FROM settings WHERE group_name IN (\'contact\', \'social\', \'legal\') OR `key` = \'site_url\''
        )['n'] ?? 0);
    }

    /**
     * Every setting with its label, group and whether it is still a dummy.
     *
     * @return array<string, array<string, mixed>> Key => row.
     */
    public static function adminAll(): array
    {
        $rows = [];
        foreach (static::select('SELECT `key`, value, label, group_name, is_placeholder FROM settings ORDER BY sort_order') as $row) {
            $rows[(string) $row['key']] = $row;
        }

        return $rows;
    }

    /**
     * Save a value. A saved value is no longer a placeholder.
     */
    public static function put(string $key, string $value): void
    {
        static::execute('UPDATE settings SET value = ?, is_placeholder = 0 WHERE `key` = ?', [$value, $key]);
    }
}
