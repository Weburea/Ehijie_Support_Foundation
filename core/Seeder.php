<?php

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;
use PDO;

/**
 * Runs the files in database/seeds in name order. Each file returns a
 * function that receives this Seeder and calls insert(). Values are always bound.
 */
final class Seeder
{
    public function __construct(
        private readonly PDO $db,
        private readonly string $path,
    ) {
    }

    /**
     * @return list<string> The seed files that ran.
     */
    public function run(): array
    {
        $files = glob($this->path . '/*.php') ?: [];
        sort($files);
        $ran = [];

        $this->db->beginTransaction();
        try {
            foreach ($files as $file) {
                $seed = require $file;
                $seed($this);
                $ran[] = basename($file, '.php');
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $ran;
    }

    /**
     * Insert one row and return its ID. Arrays are stored as JSON.
     *
     * @param array<string, mixed> $row
     */
    public function insert(string $table, array $row): int
    {
        foreach (array_merge([$table], array_keys($row)) as $name) {
            if (! preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
                throw new InvalidArgumentException("Invalid table or column name [{$name}].");
            }
        }

        $values = array_map(
            static fn (mixed $value): mixed => is_array($value)
                ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
                : (is_bool($value) ? (int) $value : $value),
            array_values($row),
        );

        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`, `', array_keys($row)),
            implode(', ', array_fill(0, count($row), '?')),
        );
        $this->db->prepare($sql)->execute($values);

        return (int) $this->db->lastInsertId();
    }

    /**
     * The ID of a row found by one column, for linking seeds together.
     */
    public function id(string $table, string $column, string $value): int
    {
        if (! preg_match('/^[a-z_][a-z0-9_]*$/', $table) || ! preg_match('/^[a-z_][a-z0-9_]*$/', $column)) {
            throw new InvalidArgumentException('Invalid table or column name.');
        }

        $statement = $this->db->prepare("SELECT id FROM `{$table}` WHERE `{$column}` = ? LIMIT 1");
        $statement->execute([$value]);
        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new InvalidArgumentException("No {$table} row where {$column} = {$value}.");
        }

        return (int) $id;
    }
}
