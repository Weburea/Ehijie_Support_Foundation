<?php

declare(strict_types=1);

namespace Core;

use PDO;
use RuntimeException;

/**
 * Runs the files in database/migrations in name order. Each file returns
 * ['up' => [sql, ...], 'down' => [sql, ...]]. A migrations table records what has run.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $db,
        private readonly string $path,
    ) {
    }

    /**
     * Run every migration that has not run yet.
     *
     * @return list<string> The names that ran.
     */
    public function migrate(): array
    {
        $this->ensureTable();
        $done = array_flip($this->ran());
        $batch = (int) $this->db->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn() + 1;
        $ran = [];

        foreach ($this->files() as $name => $file) {
            if (isset($done[$name])) {
                continue;
            }

            foreach ($this->load($file)['up'] as $sql) {
                $this->db->exec($sql);
            }

            $insert = $this->db->prepare('INSERT INTO migrations (name, batch) VALUES (?, ?)');
            $insert->execute([$name, $batch]);
            $ran[] = $name;
        }

        return $ran;
    }

    /**
     * Undo the last batch, newest first.
     *
     * @return list<string>
     */
    public function rollback(): array
    {
        $this->ensureTable();
        $batch = (int) $this->db->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn();
        $statement = $this->db->prepare('SELECT name FROM migrations WHERE batch = ? ORDER BY id DESC');
        $statement->execute([$batch]);
        $files = $this->files();
        $undone = [];

        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $name) {
            if (isset($files[$name])) {
                foreach ($this->load($files[$name])['down'] as $sql) {
                    $this->db->exec($sql);
                }
            }
            $this->db->prepare('DELETE FROM migrations WHERE name = ?')->execute([$name]);
            $undone[] = $name;
        }

        return $undone;
    }

    /**
     * Drop every table in the database, then run all migrations.
     *
     * @return list<string>
     */
    public function fresh(): array
    {
        $tables = $this->db->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM);

        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as [$table]) {
            $this->db->exec('DROP TABLE `' . str_replace('`', '``', (string) $table) . '`');
        }
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');

        return $this->migrate();
    }

    /**
     * @return list<string>
     */
    public function ran(): array
    {
        $this->ensureTable();

        return $this->db->query('SELECT name FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function ensureTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL UNIQUE,
                batch INT UNSIGNED NOT NULL,
                ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return array<string, string> Name => file path, in order.
     */
    private function files(): array
    {
        $files = [];
        foreach (glob($this->path . '/*.php') ?: [] as $file) {
            $files[basename($file, '.php')] = $file;
        }
        ksort($files);

        return $files;
    }

    /**
     * @return array{up: list<string>, down: list<string>}
     */
    private function load(string $file): array
    {
        $migration = require $file;

        if (! is_array($migration) || ! isset($migration['up'], $migration['down'])) {
            throw new RuntimeException("Migration {$file} must return ['up' => [...], 'down' => [...]].");
        }

        return $migration;
    }
}
