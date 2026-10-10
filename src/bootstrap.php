<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $parts = explode('\\', substr($class, strlen($prefix)));
    $parts[0] = strtolower($parts[0]);   // core, models, controllers

    $file = dirname(__DIR__) . '/src/' . implode('/', $parts) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

App\Core\Env::load(dirname(__DIR__) . '/.env');

require __DIR__ . '/core/helpers.php';

// Start session
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => App\Core\Env::get('APP_ENV') === 'production',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
