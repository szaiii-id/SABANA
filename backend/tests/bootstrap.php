<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

// DB_HOST differs per runner: Docker Compose exports "postgres", GitHub
// Actions exports "127.0.0.1" (service container). phpunit.xml used to
// force "postgres" unconditionally, which made every CI backend test fail
// DNS resolution. Prefer the process environment when present; the .env
// file value remains the fallback when it is not set.
$host = getenv('DB_HOST');

if ($host !== false && $host !== '') {
    $_SERVER['DB_HOST'] = $host;
    $_ENV['DB_HOST'] = $host;
}
