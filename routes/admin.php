<?php

declare(strict_types=1);

use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\UserController;

/** @var Core\Router $router */

// Every route here sits under ADMIN_PATH (/manage) and has the form token check.

// Signing in: password, then a code from an authenticator app.
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], ['throttle:10,15']);
$router->get('/two-factor', [AuthController::class, 'showTwoFactor']);
$router->post('/two-factor', [AuthController::class, 'verifyTwoFactor'], ['throttle:10,15']);
$router->get('/two-factor/setup', [AuthController::class, 'showSetup']);
$router->post('/two-factor/setup', [AuthController::class, 'confirmSetup'], ['throttle:10,15']);
$router->post('/logout', [AuthController::class, 'logout']);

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
    $router->post('/users/{id}/reset-two-factor', [UserController::class, 'resetTwoFactor']);
    $router->post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
});
