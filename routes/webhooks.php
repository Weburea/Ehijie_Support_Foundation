<?php

declare(strict_types=1);

/** @var Core\Router $router */

// Payment webhooks are added in phase two. Every route here sits under /webhooks
// and is checked by signature, not by form token.

// One-click unsubscribe from mail apps (RFC 8058). The token in the address is the proof.
$router->post('/unsubscribe/{token}', [App\Controllers\NewsletterController::class, 'oneClick'], ['throttle:30,10']);
$router->get('/unsubscribe/{token}', [App\Controllers\NewsletterController::class, 'oneClickPage']);
