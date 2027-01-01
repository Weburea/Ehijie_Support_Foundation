<?php

declare(strict_types=1);

namespace Core;

/**
 * One file from a form upload. isValid() also confirms that PHP really received
 * it from the browser, so a crafted path cannot be passed in as an upload.
 */
final class UploadedFile
{
    public function __construct(
        private readonly string $path,
        private readonly string $name,
        private readonly int $size,
        private readonly int $error,
        private readonly bool $fromForm = true,
    ) {
    }

    /**
     * @param array<string, mixed> $file One entry of $_FILES.
     */
    public static function fromArray(array $file): ?self
    {
        if (! isset($file['tmp_name'], $file['error']) || is_array($file['tmp_name'])) {
            return null;
        }

        return new self((string) $file['tmp_name'], (string) ($file['name'] ?? ''), (int) ($file['size'] ?? 0), (int) $file['error']);
    }

    /**
     * A file already on disk, for tests and the command line.
     */
    public static function local(string $path, string $name): self
    {
        return new self($path, $name, (int) @filesize($path), UPLOAD_ERR_OK, false);
    }

    public function isValid(): bool
    {
        if ($this->error !== UPLOAD_ERR_OK || $this->size <= 0) {
            return false;
        }

        return $this->fromForm ? is_uploaded_file($this->path) : is_file($this->path);
    }

    /**
     * False when the field was left empty: the browser sends an empty entry for it.
     */
    public function wasChosen(): bool
    {
        return $this->error !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * A plain-English reason when the upload failed.
     */
    public function errorMessage(): string
    {
        return match ($this->error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That file is too large.',
            UPLOAD_ERR_PARTIAL => 'The upload did not finish. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please choose a file.',
            default => 'The file could not be uploaded.',
        };
    }

    public function path(): string
    {
        return $this->path;
    }

    public function name(): string
    {
        return basename(str_replace('\\', '/', $this->name));
    }
}
