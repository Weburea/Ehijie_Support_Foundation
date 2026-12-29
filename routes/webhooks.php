<?php

declare(strict_types=1);

/** @var Core\Router $router */

// Payment webhooks are added in phase two. Every route here sits under /webhooks
// and is checked by signature, not by form token.
