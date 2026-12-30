<?php

declare(strict_types=1);

namespace Core;

class Response
{
    private const REASONS = [
        200 => 'OK', 201 => 'Created', 204 => 'No Content',
        301 => 'Moved Permanently', 302 => 'Found', 303 => 'See Other', 304 => 'Not Modified',
        307 => 'Temporary Redirect', 308 => 'Permanent Redirect',
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found',
        405 => 'Method Not Allowed', 419 => 'Page Expired', 422 => 'Unprocessable Content',
        429 => 'Too Many Requests', 500 => 'Internal Server Error', 503 => 'Service Unavailable',
    ];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = [],
    ) {
    }

    /** @var array<string, array{value: string, expires: int, secure: bool, http_only: bool}> */
    private array $cookies = [];

    /**
     * @param array<string, string> $headers
     */
    public static function html(string $body, int $status = 200, array $headers = []): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8'] + $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return new self($body, $status, ['Content-Type' => 'application/json; charset=UTF-8'] + $headers);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function setHeader(string $name, string $value): static
    {
        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * Set a cookie for the whole site, sent with SameSite=Lax.
     */
    public function withCookie(string $name, string $value, int $expires, bool $secure, bool $httpOnly = true): static
    {
        $this->cookies[$name] = ['value' => $value, 'expires' => $expires, 'secure' => $secure, 'http_only' => $httpOnly];

        return $this;
    }

    /**
     * @return array<string, array{value: string, expires: int, secure: bool, http_only: bool}>
     */
    public function cookies(): array
    {
        return $this->cookies;
    }

    /**
     * Compress pages and JSON when the browser accepts gzip and nothing has compressed them yet.
     */
    private function compress(): void
    {
        $type = (string) $this->header('Content-Type');
        if (
            $this->header('Content-Encoding') !== null
            || strlen($this->body) < 1024
            || ! function_exists('gzencode')
            || filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)
            || ! preg_match('#^(text/|application/(json|xml|manifest\+json))#', $type)
            || ! str_contains((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')
        ) {
            return;
        }

        $compressed = gzencode($this->body, 6);
        if ($compressed === false) {
            return;
        }
        $this->body = $compressed;
        $this->headers['Content-Encoding'] = 'gzip';
        $vary = $this->header('Vary');
        $this->headers['Vary'] = $vary !== null ? $vary . ', Accept-Encoding' : 'Accept-Encoding';
    }

    public function send(): void
    {
        if (! headers_sent()) {
            // Never announce the PHP version.
            header_remove('X-Powered-By');
            $this->compress();
            // A full status line, so Apache keeps codes it does not know, such as 419.
            $protocol = (string) ($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1');
            header(sprintf('%s %d %s', $protocol, $this->status, self::REASONS[$this->status] ?? 'Error'), true, $this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
            foreach ($this->cookies as $name => $cookie) {
                setcookie($name, $cookie['value'], [
                    'expires' => $cookie['expires'],
                    'path' => '/',
                    'secure' => $cookie['secure'],
                    'httponly' => $cookie['http_only'],
                    'samesite' => 'Lax',
                ]);
            }
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            echo $this->body;
        }
    }
}
