<?php

declare(strict_types=1);

/**
 * Applies SQL migrations from db/migrations in file name order.
 *
 * Usage:
 *   php bin/migrate.php            apply all pending migrations
 *   php bin/migrate.php --status   list applied and pending migrations
 *
 * Each migration runs in its own transaction together with the insert into
 * schema_migrations. If a migration fails, it is rolled back and the script
 * stops, so later migrations are not applied.
 */

$migrationsDir = dirname(__DIR__) . '/db/migrations';
$statusOnly = in_array('--status', $argv, true);

/**
 * Minimal .env reader. Does not override variables that are already set.
 * The app's Env class is not used, so the script works without the autoloader.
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

loadEnvFile('./.env');

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: 'localhost',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_NAME') ?: 'forum'
);

try {
    $pdo = new PDO($dsn, getenv('DB_USER') ?: 'forum', getenv('DB_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, 'Cannot connect to the database: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

// Only one migration run at a time (for example, two containers starting together).
// The lock is released automatically when the connection closes.
$pdo->exec("SELECT pg_advisory_lock(hashtext('forum_migrations'))");

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version    VARCHAR(255) PRIMARY KEY,
        applied_at TIMESTAMPTZ NOT NULL DEFAULT now()
    )'
);

$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob($migrationsDir . '/*.sql') ?: [];
sort($files);

if ($files === []) {
    echo "No migration files found in db/migrations.\n";
    exit(0);
}

$pending = [];
foreach ($files as $file) {
    $version = basename($file);
    if (in_array($version, $applied, true)) {
        if ($statusOnly) {
            echo "[applied] $version\n";
        }
    } else {
        $pending[] = $file;
        if ($statusOnly) {
            echo "[pending] $version\n";
        }
    }
}

if ($statusOnly) {
    exit(0);
}

if ($pending === []) {
    echo "Database is up to date.\n";
    exit(0);
}

foreach ($pending as $file) {
    $version = basename($file);
    echo "Applying $version ... ";

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "failed\nCannot read $file\n");
        exit(1);
    }

    try {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $stmt = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
        $stmt->execute(['version' => $version]);
        $pdo->commit();
        echo "done\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "failed\n" . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

echo "All pending migrations applied.\n";
