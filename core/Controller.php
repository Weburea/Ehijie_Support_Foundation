<?php

declare(strict_types=1);

namespace Core;

use Core\Exceptions\ValidationException;

abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $name, array $data = [], int $status = 200): Response
    {
        return Response::html(View::make($name, $data), $status);
    }

    protected function redirect(string $to, int $status = 302): Response
    {
        return Response::redirect(preg_match('#^https?://#', $to) ? $to : url($to), $status);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    /**
     * Validate the request or send the visitor back to the form with errors.
     *
     * @param array<string, string|list<string>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed> Only the fields named in $rules.
     */
    protected function validate(Request $request, array $rules, array $messages = []): array
    {
        $validator = new Validator($request->all(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        return $validator->validated();
    }
}
