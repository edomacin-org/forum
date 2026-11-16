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

// Refresh the logged-in user from the database so role changes and blocks
// take effect on the next request (SRS FR-AUTH-07).
if (!empty($_SESSION['user']['id'])) {
    $sessionUser = (new \App\Models\UserModel())->findById((int) $_SESSION['user']['id']);

    if ($sessionUser === null || (bool) $sessionUser['is_banned']) {
        unset($_SESSION['user']);
    } else {
        $_SESSION['user'] = [
            'id'       => (int) $sessionUser['id'],
            'username' => $sessionUser['username'],
            'role'     => $sessionUser['role'],
        ];
    }
}
