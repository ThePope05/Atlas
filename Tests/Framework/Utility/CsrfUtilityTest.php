<?php

use Framework\Utility\CsrfUtility;

return [

    // 0 : CreateCsrfToken makes a 64 char hex token and stores it in the session
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $token = (new CsrfUtility())->CreateCsrfToken();

            return preg_match('/^[0-9a-f]{64}$/', $token) === 1
                && ($_SESSION[APP_NAME . "_CSRF_TOKEN"] ?? null) === $token;
        }
    },

    // 1 : CreateCsrfToken reuses the existing session token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $first = $csrf->CreateCsrfToken();

            return $csrf->CreateCsrfToken() === $first;
        }
    },

    // 2 : CheckTokenIsValidCsrf accepts the session token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $token = $csrf->CreateCsrfToken();

            return $csrf->CheckTokenIsValidCsrf($token) === true;
        }
    },

    // 3 : CheckTokenIsValidCsrf rejects a wrong token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $csrf->CreateCsrfToken();

            return $csrf->CheckTokenIsValidCsrf(str_repeat("0", 64)) === false;
        }
    },

    // 4 : CheckTokenIsValidCsrf rejects an empty token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $csrf->CreateCsrfToken();

            return $csrf->CheckTokenIsValidCsrf("") === false;
        }
    },

    // 5 : DeleteToken removes the token from the session
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $csrf->DeleteToken($csrf->CreateCsrfToken());

            return !isset($_SESSION[APP_NAME . "_CSRF_TOKEN"]);
        }
    },

    // 6 : CheckTokenIsValidCsrf returns false when the session has no token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];

            try {
                return (new CsrfUtility())->CheckTokenIsValidCsrf(str_repeat("a", 64)) === false;
            } catch (\Throwable $e) {
                return false;
            }
        }
    },

    // 7 : CreateCsrfToken makes a fresh token after deletion
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            $csrf = new CsrfUtility();
            $token = $csrf->CreateCsrfToken();
            $csrf->DeleteToken($token);
            $newToken = $csrf->CreateCsrfToken();

            return $newToken !== $token && ($_SESSION[APP_NAME . "_CSRF_TOKEN"] ?? null) === $newToken;
        }
    },

];
