<?php

declare(strict_types=1);

/*
 * Small global functions used by controllers and views.
 * They are loaded once in src/bootstrap.php.
 */

/**
 * Escapes a value for safe output in HTML, so user text cannot inject tags
 * or scripts (NFR-SEC-02). Use it in every view for every variable.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Checks a CSRF token sent with a form or a fetch request (FR-AUTH-09).
 *
 * The token must match the one stored in the session. hash_equals() compares
 * in constant time, so the token cannot be guessed by measuring response time.
 *
 * @param ?string $token token from the request, or null if it was missing
 * @return bool true only when the token is present and correct
 */
function csrf_validate(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return $sessionToken !== ''
        && $token !== null
        && $token !== ''
        && hash_equals($sessionToken, $token);
}

/**
 * Formats a database timestamp for display, for example
 * "Monday 3rd of November 2026 09:15:00 AM".
 */
function format_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('l jS \o\f F Y h:i:s A');
}

/**
 * Returns the login URL that brings the user back to the current page
 * after logging in (UC-04, step 4), e.g. "/login?next=%2Fthreads%2F12".
 *
 * Only GET pages are remembered. After a POST the browser could not open
 * the same URL again, so the user goes to the home page instead.
 */
function login_url(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || safe_next($uri) === '/') {
        return '/login';
    }

    return '/login?next=' . rawurlencode($uri);
}

/**
 * Checks where the user may be sent after login and returns a safe path.
 *
 * Only local paths are allowed: they must start with one "/". "//evil.com"
 * and "/\evil.com" are rejected, because browsers treat them as other sites
 * (open redirect). The auth pages themselves are not useful targets either.
 * Anything else returns "/".
 */
function safe_next(?string $next): string
{
    // Control characters are rejected too: browsers drop a tab in "/\t/evil.com" and read "//evil.com".
    if ($next === null || $next === '' || $next[0] !== '/'
        || preg_match('#^/[/\\\\]#', $next) || preg_match('/[\x00-\x1F\x7F]/', $next)) {
        return '/';
    }

    $path = parse_url($next, PHP_URL_PATH);

    if (!is_string($path) || in_array($path, ['/login', '/register', '/logout'], true)) {
        return '/';
    }

    return $next;
}
