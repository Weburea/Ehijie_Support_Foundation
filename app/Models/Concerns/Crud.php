<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Admin reads and writes for a model with one table. The model sets TABLE, and
 * SEARCH (the column searched by the admin list box). Values are always bound.
 */
trait Crud
{
    /**
     * @return array<string, mixed>|null
     */
    public static function adminFind(int $id): ?array
    {
        return static::first('SELECT * FROM `' . static::TABLE . '` WHERE id = ?', [$id]);
    }

    /**
     * A page of rows for the admin list, optionally searched and filtered.
     *
     * @param array<string, mixed> $where Column => value, all must match.
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function adminSearch(string $query = '', array $where = [], string $order = 'id DESC', int $page = 1, int $perPage = 25): array
    {
        $conditions = [];
        $params = [];

        if ($query !== '') {
            $conditions[] = '`' . static::SEARCH . '` LIKE ?';
            $params[] = '%' . addcslashes($query, '%_\\') . '%';
        }
        foreach ($where as $column => $value) {
            if (! preg_match('/^[a-z_][a-z0-9_]*$/', $column)) {
                continue;
            }
            if ($value === null) {
                $conditions[] = "`{$column}` IS NULL";
            } else {
                $conditions[] = "`{$column}` = ?";
                $params[] = $value;
            }
        }

        if (! preg_match('/^[a-z_, ]+( (ASC|DESC))?(, [a-z_]+( (ASC|DESC))?)*$/i', $order)) {
            $order = 'id DESC';
        }

        $sqlWhere = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM `' . static::TABLE . '`' . $sqlWhere, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT * FROM `' . static::TABLE . '`' . $sqlWhere . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Insert when $id is null, otherwise update. Returns the row's ID.
     *
     * @param array<string, mixed> $data
     */
    public static function adminSave(?int $id, array $data): int
    {
        if ($id === null) {
            return static::insertRow(static::TABLE, $data);
        }

        static::updateRow(static::TABLE, $id, $data);

        return $id;
    }

    public static function adminDelete(int $id): void
    {
        static::deleteRow(static::TABLE, $id);
    }

    public static function adminSlugTaken(string $slug, ?int $exceptId = null): bool
    {
        return static::slugTaken(static::TABLE, $slug, $exceptId);
    }

    /**
     * ID => label pairs for a drop-down.
     *
     * @return array<string, string>
     */
    public static function adminOptions(string $label = 'title', string $order = 'title'): array
    {
        if (! preg_match('/^[a-z_]+$/', $label) || ! preg_match('/^[a-z_]+( (ASC|DESC))?$/i', $order)) {
            return [];
        }

        $options = [];
        foreach (static::select('SELECT id, `' . $label . '` AS label FROM `' . static::TABLE . '` ORDER BY ' . $order) as $row) {
            $options[(string) $row['id']] = (string) $row['label'];
        }

        return $options;
    }
}
