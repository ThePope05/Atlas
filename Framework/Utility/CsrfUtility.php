<?php

namespace Framework\Utility;

use Framework\Classes\Mvc\Model;
use PDO;
use PDOException;

class CsrfUtility
{
    public function CheckTokenIsValidCsrf(string $token): bool
    {
        if ($token == null)
            return false;

        $session_token = $_SESSION[APP_NAME . "_CSRF_TOKEN"] ?? null;

        return hash_equals($session_token, $token);
    }

    public function DeleteToken(string $token): void
    {
        if ($token == null)
            return;

        unset($_SESSION[APP_NAME . "_CSRF_TOKEN"]);
    }

    public function CreateCsrfToken(): string
    {
        $bytes = random_bytes(32);
        $token = bin2hex($bytes);

        return $_SESSION[APP_NAME . "_CSRF_TOKEN"] ??= $token;
    }
}
