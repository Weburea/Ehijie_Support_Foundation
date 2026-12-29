<?php

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;
use PDO;

/**
 * One PDO connection, opened on first use. Real prepared statements only.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(self::name());
        }

        return self::$pdo;
    }

    /**
     * Create the database if it does not exist yet, then connect to it.
     */
    public static function createIfMissing(): void
    {
        $name = self::name();
        $config = config('database');

        self::connect(null)->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
            $name,
            $config['charset'],
            $config['collation'],
        ));

        self::$pdo = null;
    }

    /**
     * Swap the connection, for tests.
     */
    public static function setConnection(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /**
     * The configured database name. Checked, because it cannot be a bound parameter.
     */
    public static function name(): string
    {
        $name = (string) config('database.database');

        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $name)) {
            throw new InvalidArgumentException('DB_DATABASE may only use letters, numbers and underscores.');
        }

        return $name;
    }

    private static function connect(?string $database): PDO
    {
        $config = config('database');

        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset']);
        if ($database !== null) {
            $dsn .= ';dbname=' . $database;
        }

        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    }
}
