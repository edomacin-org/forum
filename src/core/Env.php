<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Reads configuration from environment variables (NFR-MAIN-02).
 *
 * In development the values come from the .env file in the project root.
 * In production they are set by Docker Compose, and the file is not needed.
 */
final class Env
{
    /**
     * Loads KEY=value lines from a .env file into the environment.
     *
     * Empty lines and lines starting with # are skipped, and quotes around a
     * value are removed. Variables that are already set are not overwritten,
     * so real environment variables always win over the file.
     */
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\"'");

            if (getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }

    /**
     * Returns an environment variable, or $default when it is not set.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }
}
