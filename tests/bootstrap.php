<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Boot without taking over PHP's error handlers, so PHPUnit reports errors itself.
Core\App::boot(dirname(__DIR__), registerHandlers: false);
