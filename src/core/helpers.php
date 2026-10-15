<?php

declare(strict_types=1);

/**
 * Escapes output for HTML. Use it in every view for every variable.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Check if provided token is valid and same as $_SESSION[csrf_token]
 *
 * @param ?string $token
 * @return bool
 */
function csrf_validate(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return $sessionToken !== ''
        && $token !== null
        && $token !== ''
        && hash_equals($sessionToken, $token);
}

function format_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('l jS \o\f F Y h:i:s A');
}
