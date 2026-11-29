<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Holds the one PDO connection to PostgreSQL that a request uses.
 *
 * The constructor is private, so the class is used only through connection().
 */
final class Database
{
    private static ?PDO $connection = null;

    /** Private: the class is never instantiated, only connection() is used. */
    private function __construct()
    {
    }

    /**
     * Returns the shared PDO connection. It is created on the first call.
     *
     * Settings: errors throw exceptions, rows come back as associative arrays,
     * and prepares are real server-side prepares, not emulated ones.
     */
    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                Env::get('DB_HOST', 'localhost'),
                Env::get('DB_PORT', '5432'),
                Env::get('DB_NAME', 'forum')
            );

            self::$connection = new PDO(
                $dsn,
                Env::get('DB_USER', 'forum'),
                Env::get('DB_PASSWORD', ''),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }

        return self::$connection;
    }
}
