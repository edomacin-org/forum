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
