<?php

namespace Framework\Classes\Mvc;

use Framework\Classes\Database\QueryBuilder;
use Framework\Utility\DatabaseUtility;
use PDO;
use PDOException;

abstract class Model
{
    protected array $fillable = [];
    protected string $table = '';
    protected QueryBuilder $db;

    public function __construct()
    {
        $pdo = DatabaseUtility::EnsureDatabaseConnection();

        $this->db = new QueryBuilder($pdo);
    }

    protected function OnlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
