<?php

declare(strict_types=1);

/*
 * Front controller: every request goes through this file.
 *
 * The web server sends all URLs here (mod_rewrite in production, the PHP
 * built-in server in development). The file prepares the request, lists all
 * routes, and lets the router call the matching controller method.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\AttachmentController;
use App\Controllers\AuthController;
use App\Controllers\BoardController;
use App\Controllers\ModerationController;
use App\Controllers\ReplyController;
use App\Controllers\ThreadController;
use App\Controllers\ReportController;
use App\Controllers\AdminController;
use App\Core\Router;

$router = new Router();

$router->get('/', [BoardController::class, 'index']);
$router->get('/b/{slug}', [BoardController::class, 'show']);
$router->get('/threads/{id}', [ThreadController::class, 'show']);
$router->get('/attachments/{id}', [AttachmentController::class, 'show']);
$router->get('/b/{slug}/new', [ThreadController::class, 'create']);
$router->post('/b/{slug}/new', [ThreadController::class, 'store']);
$router->post('/threads/{id}/replies', [ThreadController::class, 'reply']);
$router->get('/threads/{id}/edit', [ThreadController::class, 'edit']);
$router->post('/threads/{id}/edit', [ThreadController::class, 'update']);
$router->post('/threads/{id}/delete', [ThreadController::class, 'delete']);
$router->get('/replies/{id}/edit', [ReplyController::class, 'edit']);
$router->post('/replies/{id}/delete', [ReplyController::class, 'delete']);
$router->post('/replies/{id}/edit', [ReplyController::class, 'update']);
$router->post('/threads/{id}/remove', [ThreadController::class, 'remove']);
$router->post('/replies/{id}/remove', [ReplyController::class, 'remove']);
$router->post('/replies/{id}/like', [ReplyController::class, 'like']);
$router->post('/replies/{id}/unlike', [ReplyController::class, 'unlike']);
$router->post('/threads/{id}/report', [ReportController::class, 'thread']);
$router->post('/replies/{id}/report', [ReportController::class, 'reply']);
$router->post('/threads/{id}/lock', [ThreadController::class, 'lock']);
$router->post('/threads/{id}/unlock', [ThreadController::class, 'unlock']);
$router->post('/threads/{id}/pin', [ThreadController::class, 'pin']);
$router->post('/threads/{id}/unpin', [ThreadController::class, 'unpin']);
$router->get('/moderation/reports', [ModerationController::class, 'queue']);
$router->post('/moderation/reports/{id}/review', [ModerationController::class, 'review']);
$router->post('/moderation/reports/{id}/resolve', [ModerationController::class, 'resolve']);
$router->post('/moderation/reports/{id}/dismiss', [ModerationController::class, 'dismiss']);

// auth endpoints
$router->get('/login', [AuthController::class, 'showLogin']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/account', [AuthController::class, 'showAccount']);

// admin endpoints
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/statistics', [AdminController::class, 'statistics']);
$router->post('/admin/users/{id}/role', [AdminController::class, 'updateRole']);
$router->post('/admin/users/{id}/block', [AdminController::class, 'block']);
$router->post('/admin/users/{id}/unblock', [AdminController::class, 'unblock']);
$router->post('/admin/boards', [AdminController::class, 'createBoard']);
$router->post('/admin/boards/{id}/update', [AdminController::class, 'updateBoard']);
$router->post('/admin/boards/{id}/lock', [AdminController::class, 'lockBoard']);
$router->post('/admin/boards/{id}/unlock', [AdminController::class, 'unlockBoard']);

// Only the path is used for matching; the query string (?page=2) stays in $_GET.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
