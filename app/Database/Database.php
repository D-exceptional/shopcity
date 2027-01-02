<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOStatement;
use Throwable;

class Database
{
    protected PDO $db;

    public function __construct(
        protected Connection $connection
    ) {
        $this->db = $connection->getConnection();
    }

    // =========================================
    // SYNC PDO WITH CONNECTION
    // =========================================
    /**
     * If Connection reconnected (stale connection recovery
     * in long-running workers), pick up the fresh PDO
     * instead of holding the dead one.
     */
    protected function pdoInstance(): PDO
    {
        $pdo = $this->connection->getConnection();

        if ($pdo !== $this->db) {
            $this->db = $pdo;
        }

        return $this->db;
    }

    // =========================================
    // PREPARE AND EXECUTE
    // =========================================
    protected function run(
        string $sql,
        array $params = []
    ): PDOStatement {

        $stmt = $this->pdoInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    // =========================================
    // QUERY LARGE DATA SETS
    // =========================================
    protected function queryAll(
        string $sql,
        array $params = []
    ): array {

        return $this->run($sql, $params)->fetchAll();
    }

    // =========================================
    // QUERY SINGLE DATA SET
    // =========================================
    protected function queryOne(
        string $sql,
        array $params = []
    ): ?array {

        $result = $this->run($sql, $params)->fetch();

        return $result ?: null;
    }

    // =========================================
    // EXECUTE QUERY
    // =========================================
    protected function executeQuery(
        string $sql,
        array $params = []
    ): bool {

        $this->run($sql, $params);

        return true;
    }

    // =========================================
    // EXECUTE AND GET AFFECTED ROWS
    // =========================================
    /**
     * Use this instead of executeQuery() when the caller
     * needs to know whether anything actually changed,
     * e.g. claiming a job or optimistic locking.
     */
    protected function executeStatement(
        string $sql,
        array $params = []
    ): int {

        return $this->run($sql, $params)->rowCount();
    }

    // =========================================
    // FETCH COLUMN DATA
    // =========================================
    protected function fetchColumn(
        string $sql,
        array $params = []
    ): ?int {

        $result = $this->run($sql, $params)->fetchColumn();

        return $result !== false ? (int) $result : null;
    }

    // =========================================
    // GET LAST INSERTED DATA ID
    // =========================================
    protected function lastInsertId(): int
    {
        return (int) $this->pdoInstance()->lastInsertId();
    }

    // =========================================
    // BEGIN TRANSACTION
    // =========================================
    protected function beginTransaction(): bool
    {
        $pdo = $this->pdoInstance();

        if ($pdo->inTransaction()) {
            return true;
        }

        return $pdo->beginTransaction();
    }

    // =========================================
    // COMMIT TRANSACTION
    // =========================================
    protected function commit(): bool
    {
        $pdo = $this->pdoInstance();

        if (!$pdo->inTransaction()) {
            return true;
        }

        return $pdo->commit();
    }

    // =========================================
    // ROLLBACK TRANSACTION
    // =========================================
    protected function rollback(): bool
    {
        $pdo = $this->pdoInstance();

        if (!$pdo->inTransaction()) {
            return true;
        }

        return $pdo->rollBack();
    }

    // =========================================
    // RUN TRANSACTION
    // =========================================
    protected function transaction(
        callable $callback
    ): mixed {

        $pdo = $this->pdoInstance();

        // Nested call: outer transaction owns commit/rollback
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        try {

            $pdo->beginTransaction();

            $result = $callback($pdo);

            $pdo->commit();

            return $result;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    // =========================================
    // GET DATABASE PDO INSTANCE
    // =========================================
    public function pdo(): PDO
    {
        return $this->pdoInstance();
    }
}