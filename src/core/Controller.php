<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Renders a view inside the layout. $data keys become variables in the view.
     */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }

        http_response_code($status);

        $title = $data['title'] ?? 'Forum';
        $currentUser = $this->currentUser();

        extract($data, EXTR_SKIP);

        // the view is rendered first, then placed into the layout
        ob_start();
        require $file;
        $content = ob_get_clean();

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_THROW_ON_ERROR);
    }

    /** @return array{id: int, username: string, role: string}|null */
    protected function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Access control in one place (SRS NFR-SEC-05).
     * Guests are sent to /login, users without the right role get 403.
     */
    protected function requireRole(string ...$roles): array
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->redirect('/login');
        }

        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            $this->render('errors/403', ['title' => 'Forbidden'], 403);
            exit;
        }

        return $user;
    }

    protected function notFound(): void
    {
        $this->render('errors/404', ['title' => 'Not found'], 404);
    }
}
