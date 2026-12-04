<?php

namespace Framework\Utility;

use Framework\Classes\Mvc\Model;
use PDO;
use PDOException;

class CsrfUtility
{
    private PDO $pdo;

    public function __construct()
    {
        $this->ensureActivePDO();
        $this->ensureTableExistince();
    }

    public function CheckTokenIsValidCsrf(string $token): bool
    {
        if ($token == null)
            return false;

        $statement = $this->pdo->prepare("
            SELECT * FROM sessions 
            WHERE created_at > NOW() - INTERVAL 5 MINUTE
            AND token = :session_token;
        ");

        $statement->bindValue(":session_token", $token, PDO::PARAM_STR);
        $statement->execute();

        $session = $statement->fetch(PDO::FETCH_OBJ);

        return isset($session) && $session != false;
    }

    public function CreateCsrfToken(): string
    {
        $bytes = random_bytes(32);
        $token = bin2hex($bytes);

        $statement = $this->pdo->prepare("
            INSERT INTO sessions
            (`token`)
            VALUES (:session_token);
        ");

        $statement->bindValue(":session_token", $token, PDO::PARAM_STR);
        $statement_success = $statement->execute();
        if (!$statement_success) {
            http_response_code(500);
            error_log("Failed to create CSRF token.");
            exit();
        }

        return $token;
    }

    private function ensureTableExistince(): bool
    {
        $statement = $this->pdo->prepare("SHOW TABLES LIKE 'sessions';");
        $statement->execute();

        $tables = $statement->fetchAll(PDO::FETCH_OBJ);

        if (count($tables) <= 0) {
            $statement = $this->pdo->prepare("
                CREATE TABLE `sessions` (
                    `token` VARCHAR(255) NOT NULL,
                    `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (token)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
            $statement->execute();
        }

        return true;
    }

    private function ensureActivePDO(): void
    {
        if (!isset($this->pdo))
            $this->pdo = DatabaseUtility::EnsureDatabaseConnection();
    }
}
