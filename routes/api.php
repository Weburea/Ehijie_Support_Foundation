<?php

declare(strict_types=1);

use App\Controllers\Api\V1\AlbumController;
use App\Controllers\Api\V1\DonationController;
use App\Controllers\Api\V1\DonorController;
use App\Controllers\Api\V1\EventController;
use App\Controllers\Api\V1\HealthController;
use App\Controllers\Api\V1\MilestoneController;
use App\Controllers\Api\V1\PostController;
use App\Controllers\Api\V1\ProgramController;

/** @var Core\Router $router */

// Version 1. Every route here sits under /api/v1 and is described in docs/openapi.yaml.
// Public content: a token is optional and raises the limit from 60 to 120 requests a minute.
$router->group(['middleware' => ['api']], static function (Core\Router $router): void {
    $router->get('/health', [HealthController::class, 'show']);
    $router->get('/programs', [ProgramController::class, 'index']);
    $router->get('/programs/{slug}', [ProgramController::class, 'show']);
    $router->get('/events', [EventController::class, 'index']);
    $router->get('/events/{slug}', [EventController::class, 'show']);
    $router->get('/posts', [PostController::class, 'index']);
    $router->get('/posts/{slug}', [PostController::class, 'show']);
    $router->get('/albums', [AlbumController::class, 'index']);
    $router->get('/milestones', [MilestoneController::class, 'index']);
});

// The foundation's own records: each needs a token with that ability, and every use is recorded.
// Built and tested now; they answer only once online giving is switched on.
$router->get('/donations', [DonationController::class, 'index'], ['api:donations:read']);
$router->get('/donors', [DonorController::class, 'index'], ['api:donors:read']);
