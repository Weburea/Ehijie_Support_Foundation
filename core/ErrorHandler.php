<?php

declare(strict_types=1);

namespace Core;

use Core\Exceptions\HttpException;
use Core\Exceptions\ValidationException;
use ErrorException;
use Throwable;

/**
 * Visitors see a friendly page. Details go to storage/logs only,
 * unless APP_DEBUG is on for local work.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    private static string $logDir = '';

    public static function configure(bool $debug, string $logDir): void
    {
        self::$debug = $debug;
        self::$logDir = $logDir;
    }

    /**
     * Take over PHP's own error output. Not used in tests.
     */
    public static function register(): void
    {
        ini_set('display_errors', self::$debug ? '1' : '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (! (error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::render($e, Request::capture())->send();
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::log(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
                if (! headers_sent()) {
                    Response::html(self::plainPage(500), 500)->send();
                }
            }
        });
    }

    public static function render(Throwable $e, Request $request): Response
    {
        if ($e instanceof ValidationException) {
            return self::renderValidation($e, $request);
        }

        $status = $e instanceof HttpException ? $e->status() : 500;
        $headers = $e instanceof HttpException ? $e->headers() : [];

        if ($status >= 500) {
            self::log($e);
        }

        if ($request->expectsJson()) {
            $message = $status >= 500 && ! self::$debug ? 'Something went wrong.' : $e->getMessage();

            return Response::json(['error' => ['code' => self::code($status), 'message' => $message]], $status, $headers);
        }

        if (self::$debug && $status >= 500) {
            return Response::html(self::debugPage($e), $status, $headers);
        }

        return Response::html(self::page($status), $status, $headers);
    }

    public static function log(Throwable $e): void
    {
        if (self::$logDir === '') {
            return;
        }

        if (! is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0775, true);
        }

        $entry = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString(),
        );

        @file_put_contents(self::$logDir . '/app-' . date('Y-m-d') . '.log', $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Send the visitor back to the form with errors and their input.
     */
    private static function renderValidation(ValidationException $e, Request $request): Response
    {
        if ($request->expectsJson()) {
            return Response::json([
                'error' => ['code' => 'invalid_input', 'message' => $e->getMessage(), 'fields' => $e->errors()],
            ], 422);
        }

        $old = array_diff_key($e->input(), array_flip(['_token', 'password', 'password_confirmation', 'current_password', 'code']));
        Session::flash('errors', $e->errors());
        Session::flash('old', $old);

        // Back at the form's own section, so the messages are in view, not the top of the page.
        $back = self::backUrl($request);
        $fragment = $e->fragment();
        if ($fragment !== null && preg_match('/^[A-Za-z][\w-]*$/', $fragment)) {
            $back = strtok($back, '#') . '#' . $fragment;
        }

        return Response::redirect($back, 303);
    }

    /**
     * The referring page, if it is on this site. Otherwise the home page.
     */
    private static function backUrl(Request $request): string
    {
        $referer = (string) $request->header('referer', '');
        $site = parse_url(url('/'));
        $from = parse_url($referer);

        $sameSite = $referer !== ''
            && ($from['host'] ?? null) === ($site['host'] ?? null)
            && ($from['port'] ?? null) === ($site['port'] ?? null);

        return $sameSite ? $referer : url($request->path());
    }

    private static function page(int $status): string
    {
        try {
            $view = new View(App::instance()->basePath('resources/views'));
            $name = $view->exists('errors/' . $status) ? 'errors/' . $status : 'errors/error';

            return $view->render($name, ['status' => $status]);
        } catch (Throwable $viewError) {
            self::log($viewError);

            return self::plainPage($status);
        }
    }

    private static function plainPage(int $status): string
    {
        return '<!doctype html><html lang="en-NG"><meta charset="utf-8"><title>Error ' . $status . '</title>'
            . '<p>Sorry, something went wrong. Please try again later.</p><p><a href="/">Go to the home page</a></p></html>';
    }

    private static function debugPage(Throwable $e): string
    {
        return '<!doctype html><html lang="en"><meta charset="utf-8"><title>' . e($e::class) . '</title>'
            . '<h1>' . e($e::class) . '</h1><p>' . e($e->getMessage()) . '</p>'
            . '<p>' . e($e->getFile()) . ':' . $e->getLine() . '</p><pre>' . e($e->getTraceAsString()) . '</pre></html>';
    }

    private static function code(int $status): string
    {
        return match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            419 => 'token_mismatch',
            429 => 'too_many_requests',
            503 => 'unavailable',
            default => $status >= 500 ? 'server_error' : 'error',
        };
    }
}
