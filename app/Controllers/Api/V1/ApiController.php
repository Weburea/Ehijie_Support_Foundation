<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Media;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;

/**
 * Shared API helpers: checked query parameters, pages, and the
 * { "data": ..., "meta": ... } reply shape.
 */
abstract class ApiController extends Controller
{
    protected const PER_PAGE = 20;

    /**
     * Check every query parameter. Unknown ones are refused, so a typo such as
     * "perpage" is reported instead of silently ignored.
     *
     * @param array<string, string> $rules Extra parameters for this address.
     * @return array<string, mixed> With "page" and "per_page" as whole numbers.
     */
    protected function params(Request $request, array $rules = []): array
    {
        $rules = ['page' => 'nullable|integer|min:1|max:100000', 'per_page' => 'nullable|integer|min:1|max:100'] + $rules;
        $query = $request->query();

        $errors = [];
        foreach ($query as $name => $value) {
            if (! isset($rules[$name])) {
                $errors[(string) $name] = 'This parameter is not recognised.';
            } elseif (! is_string($value)) {
                $errors[(string) $name] = 'Send this parameter once, as a single value.';
            }
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $validator = new Validator($query, $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        $data = $validator->validated();
        $data['page'] = (int) ($data['page'] ?? 1);
        $data['per_page'] = (int) ($data['per_page'] ?? static::PER_PAGE);

        return $data;
    }

    /**
     * @param list<array<string, mixed>> $items Already turned into output.
     */
    protected function paged(array $items, int $total, int $page, int $perPage): Response
    {
        return Response::json([
            'data' => $items,
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
        ]);
    }

    /**
     * @param array<string, mixed> $item
     */
    protected function single(array $item): Response
    {
        return Response::json(['data' => $item]);
    }

    /**
     * One page of a short list that is already loaded.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    protected static function slice(array $rows, int $page, int $perPage): array
    {
        return array_slice($rows, ($page - 1) * $perPage, $perPage);
    }

    /**
     * The media rows for these rows' images.
     *
     * @param list<array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    protected static function mediaFor(array $rows, string ...$columns): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $ids[] = isset($row[$column]) ? (int) $row[$column] : 0;
            }
        }

        return Media::findMany($ids);
    }

    /**
     * Addresses use lower-case slugs only; anything else cannot exist.
     */
    protected static function checkSlug(string $slug): string
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) && strlen($slug) <= 190 ? $slug : throw new NotFoundException();
    }
}
