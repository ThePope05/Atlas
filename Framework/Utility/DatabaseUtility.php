<?php

namespace Framework\Utility;

use Framework\Classes\Mvc\Model;
use PDO;
use PDOException;

class DatabaseUtility
{
    public static function EnsureDatabaseConnection(): PDO
    {
        $conn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=UTF8';

        try {
            return new PDO($conn, DB_USER, DB_PASS);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit();
        }
    }
}
