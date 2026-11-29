<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/**
 * Base class for all models.
 *
 * Wraps PDO with a few short helpers. Every query is a prepared statement
 * with named parameters, so user input is never put into SQL (NFR-SEC-01).
 */
abstract class BaseModel
{
    protected PDO $db;

    /**
     * The connection can be passed in (for tests). Otherwise the shared one is used.
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Runs a query and returns all rows.
     *
     * @param array<string, mixed> $params values for the :placeholders
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Runs a query and returns the first row, or null when there is none.
     *
     * @param array<string, mixed> $params values for the :placeholders
     * @return array<string, mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Runs an INSERT, UPDATE, or DELETE and returns the number of affected rows.
     *
     * @param array<string, mixed> $params values for the :placeholders
     */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * Runs the callback in a transaction. On an exception, everything is rolled back
     * and the exception is thrown again, so the caller can react to it.
     *
     * @return mixed whatever the callback returns
     */
    protected function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();

        try {
            $result = $callback($this->db);
            $this->db->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
