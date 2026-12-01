<?php

namespace Framework\Classes\Mvc;

use Framework\Classes\Database\QueryBuilder;
use PDO;
use PDOException;

abstract class Model
{
    protected array $fillable = [];
    protected string $table = '';
    protected QueryBuilder $db;

    public function __construct()
    {
        $conn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=UTF8';

        try {
            $pdo = new PDO($conn, DB_USER, DB_PASS);

            if (!$pdo)
                echo "Internal server error";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit();
        }

        $this->db = new QueryBuilder($pdo);
    }

    protected function OnlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
