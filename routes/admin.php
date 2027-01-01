<?php

declare(strict_types=1);

use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\AlbumController;
use App\Controllers\Admin\ApiTokenController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DonationController;
use App\Controllers\Admin\DonorController;
use App\Controllers\Admin\EmailPreviewController;
use App\Controllers\Admin\EventController;
use App\Controllers\Admin\ImpactController;
use App\Controllers\Admin\InboxController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\MilestoneController;
use App\Controllers\Admin\NewsletterController;
use App\Controllers\Admin\PageController;
use App\Controllers\Admin\PostController;
use App\Controllers\Admin\ProgramController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SubscriberController;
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

// Owners and editors: the website's content.
$router->group(['middleware' => ['auth', 'role:owner,editor']], static function (Core\Router $router): void {
    // List, add, edit and delete, the same for every content menu.
    $resources = [
        'programs' => ProgramController::class,
        'pillars' => ServiceController::class,
        'events' => EventController::class,
        'news' => PostController::class,
        'timeline' => MilestoneController::class,
        'impact' => ImpactController::class,
        'gallery' => AlbumController::class,
    ];
    foreach ($resources as $path => $controller) {
        $router->get('/' . $path, [$controller, 'index']);
        $router->get('/' . $path . '/create', [$controller, 'create']);
        $router->post('/' . $path, [$controller, 'store']);
        $router->get('/' . $path . '/{id}/edit', [$controller, 'edit']);
        $router->post('/' . $path . '/{id}', [$controller, 'update']);
        $router->post('/' . $path . '/{id}/delete', [$controller, 'destroy']);
    }

    // An album's photos and videos.
    $router->get('/gallery/{id}/photos', [AlbumController::class, 'photos']);
    $router->post('/gallery/{id}/photos/upload', [AlbumController::class, 'upload']);
    $router->post('/gallery/{id}/photos', [AlbumController::class, 'savePhotos']);
    $router->post('/gallery/{id}/videos', [AlbumController::class, 'addVideo']);
    $router->post('/gallery/{id}/videos/{videoId}/delete', [AlbumController::class, 'deleteVideo']);

    // Fixed pages can be edited, not added or deleted.
    $router->get('/pages', [PageController::class, 'index']);
    $router->get('/pages/{id}/edit', [PageController::class, 'edit']);
    $router->post('/pages/{id}', [PageController::class, 'update']);

    $router->get('/media', [MediaController::class, 'index']);
    $router->get('/media/upload', [MediaController::class, 'create']);
    $router->post('/media', [MediaController::class, 'store']);
});

// Owners and support: messages and subscribers.
$router->group(['middleware' => ['auth', 'role:owner,support']], static function (Core\Router $router): void {
    $router->get('/inbox', [InboxController::class, 'index']);
    $router->get('/inbox/export', [InboxController::class, 'export']);
    $router->get('/inbox/{id}', [InboxController::class, 'show']);
    $router->post('/inbox/{id}', [InboxController::class, 'update']);
    $router->post('/inbox/{id}/reply', [InboxController::class, 'reply']);
    $router->post('/inbox/{id}/delete', [InboxController::class, 'destroy']);

    $router->get('/subscribers', [SubscriberController::class, 'index']);
    $router->get('/subscribers/export', [SubscriberController::class, 'export']);
    $router->get('/subscribers/{id}', [SubscriberController::class, 'show']);
    $router->post('/subscribers/{id}/delete', [SubscriberController::class, 'destroy']);

    // Newsletters: write, test and send to confirmed subscribers.
    $router->get('/newsletters', [NewsletterController::class, 'index']);
    $router->get('/newsletters/create', [NewsletterController::class, 'create']);
    $router->post('/newsletters', [NewsletterController::class, 'store']);
    $router->get('/newsletters/{id}', [NewsletterController::class, 'show']);
    $router->get('/newsletters/{id}/edit', [NewsletterController::class, 'edit']);
    $router->get('/newsletters/{id}/preview', [NewsletterController::class, 'preview']);
    $router->post('/newsletters/{id}', [NewsletterController::class, 'update']);
    $router->post('/newsletters/{id}/test', [NewsletterController::class, 'test']);
    $router->post('/newsletters/{id}/send', [NewsletterController::class, 'send']);
    $router->post('/newsletters/{id}/send-more', [NewsletterController::class, 'sendMore']);
    $router->post('/newsletters/{id}/delete', [NewsletterController::class, 'destroy']);
});

// Owners only.
$router->group(['middleware' => ['auth', 'role:owner']], static function (Core\Router $router): void {
    $router->get('/users', [UserController::class, 'index']);
    $router->get('/users/create', [UserController::class, 'create']);
    $router->post('/users', [UserController::class, 'store']);
    $router->get('/users/{id}/edit', [UserController::class, 'edit']);
    $router->post('/users/{id}', [UserController::class, 'update']);
    $router->post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    $router->get('/settings', [SettingsController::class, 'show']);
    $router->post('/settings', [SettingsController::class, 'update']);
    $router->get('/api-tokens', [ApiTokenController::class, 'index']);
    $router->get('/api-tokens/create', [ApiTokenController::class, 'create']);
    $router->post('/api-tokens', [ApiTokenController::class, 'store']);
    $router->get('/api-tokens/{id}', [ApiTokenController::class, 'show']);
    $router->post('/api-tokens/{id}/revoke', [ApiTokenController::class, 'revoke']);

    // Online giving: ready, and switched off on the website until FEATURE_DONATIONS=true.
    $router->get('/donations', [DonationController::class, 'index']);
    $router->get('/donations/{id}', [DonationController::class, 'show']);
    $router->post('/donations/{id}/check', [DonationController::class, 'check']);
    $router->get('/donors', [DonorController::class, 'index']);
    $router->get('/donors/{id}', [DonorController::class, 'show']);
    $router->get('/email-preview', [EmailPreviewController::class, 'index']);
    $router->get('/email-preview/{key}', [EmailPreviewController::class, 'show']);
});
