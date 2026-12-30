<?php

declare(strict_types=1);

use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\EmailPreviewController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\UserController;

/** @var Core\Router $router */

// Every route here sits under ADMIN_PATH (/manage) and has the form token check.

// Signing in: password, then a 6-digit code sent by email.
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], ['throttle:10,15']);
$router->get('/two-factor', [AuthController::class, 'showTwoFactor']);
$router->post('/two-factor', [AuthController::class, 'verifyTwoFactor'], ['throttle:10,15']);
$router->post('/two-factor/resend', [AuthController::class, 'resendCode'], ['throttle:5,15']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot']);
$router->post('/forgot-password', [AuthController::class, 'sendReset'], ['throttle:5,15']);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset'], ['throttle:10,15']);

// Everyone signed in.
$router->group(['middleware' => ['auth']], static function (Core\Router $router): void {
    $router->get('/', [DashboardController::class, 'index']);
    $router->get('/account', [AccountController::class, 'show']);
    $router->post('/account/password', [AccountController::class, 'updatePassword']);
});

// Owners and editors.
$router->group(['middleware' => ['auth', 'role:owner,editor']], static function (Core\Router $router): void {
    $router->get('/media', [MediaController::class, 'index']);
    $router->get('/media/upload', [MediaController::class, 'create']);
    $router->post('/media', [MediaController::class, 'store']);
});

// Owners only.
$router->group(['middleware' => ['auth', 'role:owner']], static function (Core\Router $router): void {
    $router->get('/users', [UserController::class, 'index']);
    $router->get('/users/create', [UserController::class, 'create']);
    $router->post('/users', [UserController::class, 'store']);
    $router->get('/users/{id}/edit', [UserController::class, 'edit']);
    $router->post('/users/{id}', [UserController::class, 'update']);
    $router->post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    $router->get('/email-preview', [EmailPreviewController::class, 'index']);
    $router->get('/email-preview/{key}', [EmailPreviewController::class, 'show']);
});
