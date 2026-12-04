<?php

namespace Framework\Utility;

use Framework\Classes\Mvc\Model;
use PDO;
use PDOException;

class CsrfUtility
{
    private PDO $pdo;

    private function ensureTableExistince(): bool
    {
        // check if table exists

        return true;
    }

    private function CheckUserHasValidCsrf(): bool
    {
        $token = $_SESSION["CSRF_TOKEN"];

        return isset($token);
    }
}
