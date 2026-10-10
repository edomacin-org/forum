<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\BoardController;
use App\Core\Env;
use App\Core\Router;

$router = new Router();

$router->get('/', [BoardController::class, 'index']);
$router->get('/b/{slug}', [BoardController::class, 'show']);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
