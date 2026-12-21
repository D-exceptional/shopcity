<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Application;
use PDO;
use PDOException;
use Exception;

class Connection
{
    protected ?PDO $sharedConnection = null;

    public function __construct(
        protected Application $app
    ) {
        if ($this->sharedConnection === null) {
            $this->sharedConnection = $this->connect();
        }
    }

    // =========================================
    // ESTABLISH DATABASE CONNECTION
    // =========================================
    protected function connect(): PDO
    {
        $dbConfig = $this->app->config()
            ->get('database.mysql', []); 

        $host =  $dbConfig['host'] ?? 'mysql';
        $db   =  $dbConfig['name'] ?? 'shopcity';
        $user =  $dbConfig['user'] ?? 'shopcity_user';
        $pass =  $dbConfig['pass'] ?? '';

        if (!$db || !$user) {
            throw new Exception(
                'Database environment variables not set.'
            );
        }

        $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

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

                    PDO::ATTR_PERSISTENT => true
                ]
            );

        } catch (PDOException $e) {

            throw new Exception(
                'Database connection failed: ' .
                $e->getMessage()
            );
        }
    }

    // =========================================
    // GET DATABASE CONNECTION INSTANCE
    // =========================================
    public function getConnection(): PDO
    {
        return $this->sharedConnection;
    }
}