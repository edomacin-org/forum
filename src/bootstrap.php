<?php

declare(strict_types=1);

/*
 * Prepares every request before routing. Included by public/index.php.
 *
 * Steps: register the class autoloader, load .env, load the helpers, start
 * the session with safe cookie settings, create the CSRF token, and refresh
 * the logged-in user from the database.
 */

// Maps a class name to a file: App\Models\ReplyModel -> src/models/ReplyModel.php.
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

// Session cookie cannot be read by JavaScript, is not sent on cross-site
// requests, and is sent only over HTTPS in production (NFR-SEC-04).
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => App\Core\Env::get('APP_ENV') === 'production',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// One random CSRF token per session. Forms send it in a hidden field, and
// fetch requests send it in the X-CSRF-Token header.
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
