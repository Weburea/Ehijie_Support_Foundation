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
