<?php

declare(strict_types=1);

namespace Core\Exceptions;

use RuntimeException;

class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors One message per field.
     * @param array<string, mixed>  $input  The submitted values, refilled on the form.
     * @param string|null           $fragment The section of the page to return to, such as "newsletter".
     */
    public function __construct(
        private readonly array $errors,
        private readonly array $input = [],
        private readonly ?string $fragment = null,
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

    public function fragment(): ?string
    {
        return $this->fragment;
    }
}
