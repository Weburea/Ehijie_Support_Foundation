<?php

declare(strict_types=1);

namespace Core;

use Closure;
use PDO;
use Throwable;

/**
 * Base for models. All SQL lives in models and goes through these helpers,
 * which always use prepared statements. Never join values into SQL.
 */
abstract class Model
{
    protected static function db(): PDO
    {
        return Database::connection();
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    protected static function select(string $sql, array $params = []): array
    {
        $statement = static::db()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    protected static function first(string $sql, array $params = []): ?array
    {
        $statement = static::db()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Run an insert, update or delete. Returns the number of rows changed.
     *
     * @param array<int|string, mixed> $params
     */
    protected static function execute(string $sql, array $params = []): int
    {
        $statement = static::db()->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }

    /**
     * Run an insert and return the new row's ID.
     *
     * @param array<int|string, mixed> $params
     */
    protected static function insert(string $sql, array $params = []): int
    {
        static::execute($sql, $params);

        return (int) static::db()->lastInsertId();
    }

    /**
     * Insert a row from column => value pairs. Column names are checked; values are bound.
     *
     * @param array<string, mixed> $data
     */
    protected static function insertRow(string $table, array $data): int
    {
        self::checkNames($table, array_keys($data));

        return static::insert(
            sprintf('INSERT INTO `%s` (`%s`) VALUES (%s)', $table, implode('`, `', array_keys($data)), implode(', ', array_fill(0, count($data), '?'))),
            array_values($data),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function updateRow(string $table, int $id, array $data): void
    {
        if ($data === []) {
            return;
        }
        self::checkNames($table, array_keys($data));

        static::execute(
            sprintf('UPDATE `%s` SET %s WHERE id = ?', $table, implode(', ', array_map(static fn (string $c): string => "`{$c}` = ?", array_keys($data)))),
            [...array_values($data), $id],
        );
    }

    protected static function deleteRow(string $table, int $id): void
    {
        self::checkNames($table, []);
        static::execute(sprintf('DELETE FROM `%s` WHERE id = ?', $table), [$id]);
    }

    /**
     * True when another row already uses this slug.
     */
    protected static function slugTaken(string $table, string $slug, ?int $exceptId = null): bool
    {
        self::checkNames($table, []);

        return static::first(
            sprintf('SELECT id FROM `%s` WHERE slug = ? AND id <> ? LIMIT 1', $table),
            [$slug, $exceptId ?? 0],
        ) !== null;
    }

    /**
     * @param list<string> $columns
     */
    private static function checkNames(string $table, array $columns): void
    {
        foreach ([$table, ...$columns] as $name) {
            if (! preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException("Invalid table or column name [{$name}].");
            }
        }
    }

    /**
     * @template T
     * @param Closure(): T $callback
     * @return T
     */
    protected static function transaction(Closure $callback): mixed
    {
        $db = static::db();
        $db->beginTransaction();

        try {
            $result = $callback();
            $db->commit();

            return $result;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
