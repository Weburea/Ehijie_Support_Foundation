<?php

declare(strict_types=1);

namespace App\Requests;

use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Validator;

/**
 * A form's rules in one place. Controllers call validated(), which sends the
 * visitor back to the form with messages when something is wrong.
 */
abstract class FormRequest
{
    public function __construct(protected readonly Request $request)
    {
    }

    /**
     * @return array<string, string|list<string>>
     */
    abstract protected function rules(): array;

    /**
     * Custom messages, keyed "field.rule".
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        $validator = new Validator($this->request->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $this->request->all());
        }

        return $validator->validated();
    }
}
