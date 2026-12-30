<?php

declare(strict_types=1);

namespace Core;

final class Request
{
    /**
     * @param array<string, mixed>  $query
     * @param array<string, mixed>  $body
     * @param array<string, mixed>  $server
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $files
     * @param array<string, string> $headers     Lower-case names.
     * @param array<string, string> $routeParams
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $server = [],
        private readonly array $cookies = [],
        private readonly array $files = [],
        private readonly array $headers = [],
        private array $routeParams = [],
    ) {
    }

    public static function capture(): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string) $value;
            }
        }
        foreach (['CONTENT_TYPE', 'CONTENT_LENGTH'] as $key) {
            if (isset($_SERVER[$key])) {
                $headers[strtolower(str_replace('_', '-', $key))] = (string) $_SERVER[$key];
            }
        }
        // Some Apache setups pass the API token only through a rewrite variable (see public/.htaccess).
        if (! isset($headers['authorization'])) {
            $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION'] ?? null;
            if (is_string($auth) && $auth !== '') {
                $headers['authorization'] = $auth;
            }
        }

        $body = $_POST;
        if (str_contains($headers['content-type'] ?? '', 'application/json')) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            $body = is_array($decoded) ? $decoded : [];
        }

        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        $path = self::stripBaseFolder($path, (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::normalisePath($path),
            $_GET,
            $body,
            $_SERVER,
            $_COOKIE,
            $_FILES,
            $headers,
        );
    }

    /**
     * Build a request by hand, for tests and the command line.
     *
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, mixed>  $server
     * @param array<string, UploadedFile> $files
     */
    public static function create(string $method, string $uri, array $data = [], array $headers = [], array $server = [], array $files = [], array $cookies = []): self
    {
        $method = strtoupper($method);
        $parts = parse_url($uri);
        $query = [];
        parse_str($parts['query'] ?? '', $query);

        $isRead = in_array($method, ['GET', 'HEAD'], true);

        return new self(
            $method,
            self::normalisePath($parts['path'] ?? '/'),
            $isRead ? array_merge($query, $data) : $query,
            $isRead ? [] : $data,
            $server + ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri],
            $cookies,
            $files,
            array_change_key_case($headers, CASE_LOWER),
        );
    }

    /**
     * Remove the folder the site runs from, when it is not the web root. Covers both
     * "/site/public/index.php" reached directly and "/site/..." passed into public/
     * by the root .htaccess, as under XAMPP's htdocs.
     */
    public static function stripBaseFolder(string $path, string $scriptName): string
    {
        $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $candidates = [$scriptDir];
        if (str_ends_with($scriptDir, '/public')) {
            $candidates[] = substr($scriptDir, 0, -strlen('/public'));
        }

        foreach ($candidates as $base) {
            if ($base === '') {
                continue;
            }
            if ($path === $base) {
                return '/';
            }
            if (str_starts_with($path, $base . '/')) {
                return substr($path, strlen($base));
            }
        }

        return $path;
    }

    private static function normalisePath(string $path): string
    {
        return '/' . trim($path, '/');
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    /**
     * Path without query string, always starting with "/" and with no trailing slash.
     */
    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->query : ($this->query[$key] ?? $default);
    }

    /**
     * A value from the form body, falling back to the query string.
     */
    public function input(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->all();
        }

        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function files(): array
    {
        return $this->files;
    }

    /**
     * One uploaded file, or null when none was sent.
     */
    public function file(string $name): ?UploadedFile
    {
        $file = $this->files[$name] ?? null;

        if ($file instanceof UploadedFile) {
            return $file;
        }

        return is_array($file) ? UploadedFile::fromArray($file) : null;
    }

    /**
     * Every file from a multiple upload field, such as <input name="photos[]" multiple>.
     *
     * @return list<UploadedFile>
     */
    public function fileList(string $name): array
    {
        $files = $this->files[$name] ?? [];

        // Tests and the command line pass a list of UploadedFile objects.
        if (is_array($files) && array_is_list($files)) {
            return array_values(array_filter($files, static fn ($f): bool => $f instanceof UploadedFile));
        }

        // PHP groups multiple uploads by property: name[], tmp_name[], size[], error[].
        if (! is_array($files) || ! is_array($files['tmp_name'] ?? null)) {
            $single = $this->file($name);

            return $single !== null ? [$single] : [];
        }

        $list = [];
        foreach ($files['tmp_name'] as $i => $tmp) {
            if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $list[] = new UploadedFile((string) $tmp, (string) ($files['name'][$i] ?? ''), (int) ($files['size'][$i] ?? 0), (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE));
        }

        return $list;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isSecure(): bool
    {
        $https = strtolower((string) ($this->server['HTTPS'] ?? ''));

        return ($https !== '' && $https !== 'off') || (int) ($this->server['SERVER_PORT'] ?? 0) === 443;
    }

    public function expectsJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains((string) $this->header('accept', ''), 'application/json');
    }

    public function routeParam(string $name, ?string $default = null): ?string
    {
        return $this->routeParams[$name] ?? $default;
    }

    /**
     * @param array<string, string> $params
     */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }
}
