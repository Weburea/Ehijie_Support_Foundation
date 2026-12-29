<?php

declare(strict_types=1);

namespace Core\Exceptions;

use RuntimeException;

class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors One message per field.
     * @param array<string, mixed>  $input  The submitted values, refilled on the form.
     */
    public function __construct(
        private readonly array $errors,
        private readonly array $input = [],
    ) {
        parent::__construct('The submitted data is not valid.', 422);
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function input(): array
    {
        return $this->input;
    }
}
