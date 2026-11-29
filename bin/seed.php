<?php

declare(strict_types=1);

/**
 * Loads demo data into the DEVELOPMENT database.
 *
 * Usage:
 *   php bin/seed.php
 *
 * What it does:
 *   1. Reads .env (only for variables that are not already set in the environment).
 *   2. Refuses to run unless APP_ENV is "development".
 *   3. Checks that the migrations have been applied (users and boards exist).
 *   4. Creates the demo users (one per role) with hashed passwords.
 *   5. Runs every file in db/seeds/ in name order, each in its own transaction.
 *
 * Seed files are not recorded anywhere, so they must be idempotent:
 * use INSERT ... ON CONFLICT DO NOTHING.
 */

const DEMO_PASSWORD = 'demo1234';

$root = dirname(__DIR__);

/**
 * Minimal .env reader. Does not override variables that are already set.
 */
function loadEnvFile(string $path): void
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

/** Prints an error to STDERR and stops the script with exit code 1. */
function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

loadEnvFile('./.env');

// Guard: seeds contain demo passwords and fake users, so they must never run
// outside the development environment.
$appEnv = getenv('APP_ENV') ?: '';
if ($appEnv !== 'development') {
    fail("Seeding is allowed only when APP_ENV=development (current: '" . ($appEnv ?: 'not set') . "').");
}

try {
    $pdo = new PDO(
        sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'forum'
        ),
        getenv('DB_USER') ?: 'forum',
        getenv('DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    fail('Cannot connect to the database: ' . $e->getMessage());
}

// The schema must exist before seeding. Run bin/migrate.php first.
$tables = $pdo->query(
    "SELECT to_regclass('public.users') AS users, to_regclass('public.boards') AS boards"
)->fetch();

if ($tables['users'] === null || $tables['boards'] === null) {
    fail('Tables users and boards do not exist. Run "php bin/migrate.php" first.');
}

echo "Seeding development database.\n";

// ---------------------------------------------------------------------------
// 1. Demo users (one per role). Passwords are hashed with password_hash().
// ---------------------------------------------------------------------------

$demoUsers = [
    ['username' => 'demo_user',      'email' => 'user@example.com',      'role' => 'user'],
    ['username' => 'demo_moderator', 'email' => 'moderator@example.com', 'role' => 'moderator'],
    ['username' => 'demo_admin',     'email' => 'admin@example.com',     'role' => 'admin'],
];

echo 'Demo users ... ';

try {
    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash, role)
         VALUES (:username, :email, :password_hash, :role)
         ON CONFLICT (username) DO NOTHING'
    );

    $hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);

    foreach ($demoUsers as $user) {
        $insertUser->execute([
            'username'      => $user['username'],
            'email'         => $user['email'],
            'password_hash' => $hash,
            'role'          => $user['role'],
        ]);
    }

    $pdo->commit();
    echo "done\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail('failed: ' . $e->getMessage());
}

// ---------------------------------------------------------------------------
// 2. SQL seed files from db/seeds/, in name order.
// ---------------------------------------------------------------------------

$seedFiles = glob($root . '/db/seeds/*.sql') ?: [];
sort($seedFiles);

if ($seedFiles === []) {
    echo "No seed files found in db/seeds.\n";
} else {
    foreach ($seedFiles as $file) {
        $name = basename($file);
        echo "Seeding $name ... ";

        $sql = file_get_contents($file);
        if ($sql === false) {
            fail("failed\nCannot read $file");
        }

        try {
            $pdo->beginTransaction();
            $pdo->exec($sql);
            $pdo->commit();
            echo "done\n";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            fail("failed\n" . $e->getMessage());
        }
    }
}

echo "\nDemo accounts (password: " . DEMO_PASSWORD . "):\n";
foreach ($demoUsers as $user) {
    echo sprintf("  %-16s %s\n", $user['username'], $user['role']);
}
echo "\nSeeding finished.\n";
