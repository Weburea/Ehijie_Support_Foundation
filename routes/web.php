<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Controllers\ConsentController;
use App\Controllers\ContactController;
use App\Controllers\EventController;
use App\Controllers\GalleryController;
use App\Controllers\GetInvolvedController;
use App\Controllers\HomeController;
use App\Controllers\NewsletterController;
use App\Controllers\PageController;
use App\Controllers\PostController;
use App\Controllers\ProgramController;
use App\Controllers\ServiceController;
use App\Controllers\SitemapController;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;
use Core\View;

/** @var Core\Router $router */

$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [AboutController::class, 'index']);

$router->get('/services', [ServiceController::class, 'index']);
$router->get('/services/{slug}', [ServiceController::class, 'show']);

$router->get('/programs', [ProgramController::class, 'index']);
$router->get('/programs/{slug}', [ProgramController::class, 'show']);

$router->get('/events', [EventController::class, 'index']);
$router->get('/events/{slug}', [EventController::class, 'show']);
$router->get('/events/{slug}/calendar.ics', [EventController::class, 'calendar']);
$router->post('/events/{slug}/register', [EventController::class, 'register'], ['throttle:5,10']);

$router->get('/gallery', [GalleryController::class, 'index']);
$router->get('/gallery/{slug}', [GalleryController::class, 'show']);

$router->get('/news', [PostController::class, 'index']);
$router->get('/news/{slug}', [PostController::class, 'show']);

// Forms. Each post is rate limited per visitor, on top of the form token.
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'store'], ['throttle:5,10']);
$router->get('/get-involved', [GetInvolvedController::class, 'show']);
$router->post('/get-involved', [GetInvolvedController::class, 'store'], ['throttle:5,10']);
$router->post('/newsletter', [NewsletterController::class, 'store'], ['throttle:5,10']);
$router->get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm']);
$router->get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe']);
$router->post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'leave'], ['throttle:10,10']);

$router->get('/privacy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/cookies', [PageController::class, 'cookies']);
$router->post('/cookies/consent', [ConsentController::class, 'store'], ['throttle:20,1']);

// For search engines.
$router->get('/sitemap.xml', [SitemapController::class, 'sitemap']);
$router->get('/robots.txt', [SitemapController::class, 'robots']);

// Local-only pages: the design system, and a page that proves the core works
// (routing, views, the form token, validation and rate limiting). Never on the live site.
if (in_array(config('app.env'), ['local', 'testing'], true)) {
    $router->get('/styleguide', static fn (): Response => Response::html(View::make('pages/styleguide')));

    $router->get('/core-check', static fn (): Response => Response::html(
        View::make('pages/core-check', ['title' => 'Core check', 'sent' => null]),
    ));

    $router->post('/core-check', static function (Request $request): Response {
        $validator = new Validator($request->all(), ['name' => 'required|string|max:80']);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        return Response::html(View::make('pages/core-check', [
            'title' => 'Core check',
            'sent' => $validator->validated()['name'],
        ]));
    }, ['throttle:10,1']);
}
