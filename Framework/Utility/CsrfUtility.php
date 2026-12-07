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
        return;
    }

    public function CheckTokenIsValidCsrf(string $token): bool
    {
        if ($token == null)
            return false;

        $session_token = $_SESSION["TEST_SESSION"];

        return isset($session_token) && md5($session_token) == $token;
    }

    public function DeleteToken(string $token): void
    {
        if ($token == null)
            return;

        unset($_SESSION["TEST_SESSION"]);
    }

    public function CreateCsrfToken(): string
    {
        $bytes = random_bytes(32);
        $token = bin2hex($bytes);

        $_SESSION["TEST_SESSION"] = $token;

        return md5($token);
    }
}
