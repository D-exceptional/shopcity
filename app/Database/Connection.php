<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Application;
use PDO;
use PDOException;
use Exception;

class Connection
{
    protected ?PDO $pdo = null;

    public function __construct(
        protected Application $app
    ) {}

    // =========================================
    // GET DATABASE CONNECTION INSTANCE
    // =========================================
    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = $this->connect();
        }

        return $this->pdo;
    }

    // =========================================
    // RECONNECT (for long-running workers)
    // =========================================
    public function reconnect(): PDO
    {
        $this->pdo = null;

        return $this->getConnection();
    }

    // =========================================
    // ESTABLISH DATABASE CONNECTION
    // =========================================
    protected function connect(): PDO
    {
        $dbConfig = $this->app->config()
            ->get('database.mysql', []);

        $host = $dbConfig['host'] ?? 'mysql';
        $port = $dbConfig['port'] ?? 3306;
        $db   = $dbConfig['name'] ?? null;
        $user = $dbConfig['user'] ?? null;
        $pass = $dbConfig['pass'] ?? '';

        if (!$db || !$user) {
            throw new Exception(
                'Database environment variables not set.'
            );
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

        try {

            return new PDO(
                $dsn,
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE =>
                        PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE =>
                        PDO::FETCH_ASSOC,

                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

        } catch (PDOException $e) {

            throw new Exception(
                'Database connection failed: ' .
                $e->getMessage(),
                0,
                $e
            );
        }
    }
}