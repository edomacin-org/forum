<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base class for all controllers.
 *
 * Gives every controller the same tools: render a view, redirect, answer
 * with JSON, read the logged-in user, and check access in one place.
 */
abstract class Controller
{
    /**
     * Renders a view inside the layout. $data keys become variables in the view.
     *
     * Every view also gets $title and $currentUser. The view is rendered into
     * $content first, and then the layout prints it in the page frame.
     *
     * @param string               $view   path under src/views without ".php", e.g. "threads/show"
     * @param array<string, mixed> $data   variables for the view
     * @param int                  $status HTTP status code of the response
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

    /**
     * Sends the browser to another URL and stops the request.
     * Used after every successful POST (Post/Redirect/Get).
     */
    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Sends $data as a JSON response. Used by fetch endpoints such as likes.
     *
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * Returns the logged-in user from the session, or null for a guest.
     *
     * @return array{id: int, username: string, role: string}|null
     */
    protected function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Access control in one place (SRS NFR-SEC-05).
     * Guests are sent to /login (and back afterwards), users without the right role get 403.
     * With no roles given, any logged-in user is allowed.
     *
     * @param string ...$roles allowed roles, e.g. 'moderator', 'admin'
     * @return array{id: int, username: string, role: string} the logged-in user
     */
    protected function requireRole(string ...$roles): array
    {
        $user = $this->currentUser();

        if ($user === null) {
            // The login page sends the guest back here afterwards (UC-04).
            $this->redirect(login_url());
        }

        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            $this->render('errors/403', ['title' => 'Forbidden'], 403);
            exit;
        }

        return $user;
    }

    /** Renders the 404 page. */
    protected function notFound(): void
    {
        $this->render('errors/404', ['title' => 'Not found'], 404);
    }
}
