<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Services\AdminAuth;
use Core\Controller;
use Core\Response;
use Core\Session;

/**
 * Shared helpers for admin screens.
 */
abstract class AdminController extends Controller
{
    /**
     * Address of an admin page, such as admin_url('users').
     */
    protected static function adminUrl(string $path = ''): string
    {
        return url(config('app.admin_path') . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    protected function toAdmin(string $path = '', ?string $message = null): Response
    {
        if ($message !== null) {
            Session::flash('status', $message);
        }

        return Response::redirect(self::adminUrl($path), 303);
    }

    /**
     * @return array<string, mixed>
     */
    protected function user(): array
    {
        return AdminAuth::user() ?? [];
    }
}
