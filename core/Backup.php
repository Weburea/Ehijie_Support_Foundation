<?php

declare(strict_types=1);

namespace Core;

use PDO;
use RuntimeException;

/**
 * Database backups as gzipped SQL, written by PHP alone so they work on any host
 * (no mysqldump needed). Each table is dropped, created and filled again on restore.
 *
 * Values are quoted by PDO, which escapes line breaks, so every statement ends with
 * ";\n" and nothing inside a value can be mistaken for the end of one.
 */
final class Backup
{
    private const ROWS_PER_INSERT = 200;

    public function __construct(private readonly PDO $db, private readonly string $directory)
    {
    }

    /**
     * Write a backup and return its path. Only the newest $keep backups are kept.
     */
    public function create(int $keep = 14): string
    {
        if (! is_dir($this->directory) && ! mkdir($this->directory, 0775, true) && ! is_dir($this->directory)) {
            throw new RuntimeException('Could not create ' . $this->directory);
        }

        $file = $this->directory . '/db-' . date('Y-m-d-His') . '.sql.gz';
        $out = gzopen($file, 'wb6');
        if ($out === false) {
            throw new RuntimeException('Could not write ' . $file);
        }

        gzwrite($out, '-- Database backup, ' . date(DATE_ATOM) . "\n");
        gzwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n");

        foreach ($this->db->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM) as [$table]) {
            $quoted = $this->identifier((string) $table);
            $create = $this->db->query('SHOW CREATE TABLE ' . $quoted)->fetch(PDO::FETCH_NUM)[1];
            gzwrite($out, "\nDROP TABLE IF EXISTS {$quoted};\n{$create};\n");

            $rows = $this->db->query('SELECT * FROM ' . $quoted, PDO::FETCH_ASSOC);
            $batch = [];
            $columns = null;
            foreach ($rows as $row) {
                $columns ??= implode(', ', array_map(fn (string $c): string => $this->identifier($c), array_keys($row)));
                $batch[] = '(' . implode(', ', array_map(fn (mixed $v): string => $v === null ? 'NULL' : (string) $this->db->quote((string) $v), $row)) . ')';
                if (count($batch) === self::ROWS_PER_INSERT) {
                    gzwrite($out, "INSERT INTO {$quoted} ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch !== []) {
                gzwrite($out, "INSERT INTO {$quoted} ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
        }

        gzwrite($out, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
        gzclose($out);

        $this->prune($keep);

        return $file;
    }

    /**
     * Replace the database's tables with those in a backup. Returns the number of statements run.
     */
    public function restore(string $file): int
    {
        $sql = @gzdecode((string) @file_get_contents($file));
        if (! is_string($sql) || ! str_starts_with($sql, '-- Database backup,')) {
            throw new RuntimeException('This is not a backup made by "php cli.php backup".');
        }

        $count = 0;
        foreach (preg_split('/;\n/', $sql) ?: [] as $statement) {
            $statement = trim((string) preg_replace('/^--.*$/m', '', $statement));
            if ($statement !== '') {
                $this->db->exec($statement);
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<string> Backup files, newest first.
     */
    public function list(): array
    {
        $files = glob($this->directory . '/db-*.sql.gz') ?: [];
        rsort($files);

        return $files;
    }

    private function prune(int $keep): void
    {
        foreach (array_slice($this->list(), max(1, $keep)) as $old) {
            @unlink($old);
        }
    }

    private function identifier(string $name): string
    {
        if (! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new RuntimeException('Unexpected table or column name: ' . $name);
        }

        return '`' . $name . '`';
    }
}
