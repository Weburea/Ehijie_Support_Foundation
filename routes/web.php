<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;
use Core\View;

/** @var Core\Router $router */

$router->get('/', [HomeController::class, 'index']);

// Local-only page that proves the core works: routing, views, the form token,
// validation and rate limiting. It is never registered on the live site.
if (in_array(config('app.env'), ['local', 'testing'], true)) {
    // Private design system page. Approve the look here before building pages.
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
