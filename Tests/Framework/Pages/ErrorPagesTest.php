<?php

// The 404 page and a denying middleware end the request with exit, which would also end the test runner.
// Those requests are rendered in a child PHP process instead (still no server): the child fakes the
// request, runs the router, prints the HTML on stdout and the status code on stderr when it shuts down.
// The CSRF 403 page returns normally, so it is rendered in-process.

use Framework\Classes\FileCompiler\ViewEngine;
use Framework\Classes\Mvc\Controller;
use Framework\Classes\Routing\Route;
use Framework\Classes\Routing\Router;

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

class ErrorPagesTestFormController extends Controller
{
    public function Save()
    {
        echo "SAVED";
    }
}

class ErrorPagesTestRequest
{
    private static array $results = [];

    // Runs $requestCode in a child PHP process (once per key) and returns ["html", "stderr", "xpath"]
    public static function InChild(string $key, string $requestCode): array
    {
        if (isset(self::$results[$key]))
            return self::$results[$key];

        $childCode = '<?php
chdir(' . var_export(PATH_ROOT, true) . ');
require "vendor/autoload.php";
require "Config/config.php";
require_once "Framework/Constants/GlobalFunctions.php";
register_shutdown_function(function () { fwrite(fopen("php://stderr", "w"), "STATUS:" . http_response_code()); });
' . $requestCode;

        $process = proc_open([PHP_BINARY], [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pipes);
        fwrite($pipes[0], $childCode);
        fclose($pipes[0]);
        $html = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return self::$results[$key] = ["html" => $html, "stderr" => $stderr, "xpath" => self::xpath($html)];
    }

    // GET of an unknown URL, routed with the real routes.php
    public static function NotFound(): array
    {
        return self::InChild("404", '
$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["REQUEST_URI"] = "/this-page-does-not-exist";
$_SESSION = [];
$router = new Framework\Classes\Routing\Router();
require "routes.php";
(new Framework\Classes\ModuleLoader\ModuleEngine())->LoadModules();
$router->ProcessUri();
echo "AFTER_EXIT";
');
    }

    // GET of a route whose middleware denies the request
    public static function Denied(): array
    {
        return self::InChild("403", '
class DenyMiddleware extends Framework\Classes\Routing\Middleware
{
    public function Handle(): bool { return false; }
}

class SecretController extends Framework\Classes\Mvc\Controller
{
    public function Index() { echo "SECRET_CONTENT"; }
}

$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["REQUEST_URI"] = "/secret";
$_SESSION = [];
$router = new Framework\Classes\Routing\Router();
Framework\Classes\Routing\Route::Get("/secret", [SecretController::class, "Index"], [DenyMiddleware::class]);
$router->ProcessUri();
echo "AFTER_EXIT";
');
    }

    // POST with a forged CSRF token, rendered in-process. Returns ["html", "status", "xpath"]
    public static function ForgedCsrf(): array
    {
        if (isset(self::$results["csrf"]))
            return self::$results["csrf"];

        $_SESSION = [APP_NAME . "_CSRF_TOKEN" => "real-token"];
        $_POST = ["csrf_token" => "forged-token"];
        $_SERVER['REQUEST_METHOD'] = "POST";
        $_SERVER['REQUEST_URI'] = "/save";

        $router = new Router();
        Route::Post("/save", [ErrorPagesTestFormController::class, "Save"]);

        http_response_code(200);
        ob_start();
        try {
            $router->ProcessUri();
        } finally {
            $html = ob_get_clean();
            $_POST = [];
            $_SESSION = [];
        }

        return self::$results["csrf"] = ["html" => $html, "status" => http_response_code(), "xpath" => self::xpath($html)];
    }

    private static function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html !== "" ? $html : "<html></html>");
        libxml_clear_errors();

        return new DOMXPath($dom);
    }
}

return [

    // 0 : An unknown URL responds with 404
    new class
    {
        public function Assert()
        {
            return str_contains(ErrorPagesTestRequest::NotFound()["stderr"], "STATUS:404");
        }
    },

    // 1 : The 404 error page shows the message, code and title
    new class
    {
        public function Assert()
        {
            $xpath = ErrorPagesTestRequest::NotFound()["xpath"];

            return $xpath->query("//h1[@class='error-msg']")->item(0)?->textContent === "Oops, this page can't be found!"
                && $xpath->query("//body/h2")->item(0)?->textContent === "404"
                && $xpath->query("//head/title")->item(0)?->textContent === "404";
        }
    },

    // 2 : Nothing runs after the 404 page
    new class
    {
        public function Assert()
        {
            return !str_contains(ErrorPagesTestRequest::NotFound()["html"], "AFTER_EXIT");
        }
    },

    // 3 : A POST to a GET-only route responds with 404
    new class
    {
        public function Assert()
        {
            $result = ErrorPagesTestRequest::InChild("post-404", '
$_SERVER["REQUEST_METHOD"] = "POST";
$_SERVER["REQUEST_URI"] = "/";
$_POST = [];
$_SESSION = [];
$router = new Framework\Classes\Routing\Router();
require "routes.php";
$router->ProcessUri();
');

            return str_contains($result["stderr"], "STATUS:404")
                && str_contains($result["html"], "Oops, this page can&#039;t be found!");
        }
    },

    // 4 : A denying middleware responds with 403
    new class
    {
        public function Assert()
        {
            return str_contains(ErrorPagesTestRequest::Denied()["stderr"], "STATUS:403");
        }
    },

    // 5 : The 403 error page shows the message and code
    new class
    {
        public function Assert()
        {
            $xpath = ErrorPagesTestRequest::Denied()["xpath"];

            return $xpath->query("//h1[@class='error-msg']")->item(0)?->textContent === "Oops, you're not allowed to view this page!"
                && $xpath->query("//body/h2")->item(0)?->textContent === "403";
        }
    },

    // 6 : The protected controller never runs
    new class
    {
        public function Assert()
        {
            $html = ErrorPagesTestRequest::Denied()["html"];

            return !str_contains($html, "SECRET_CONTENT") && !str_contains($html, "AFTER_EXIT");
        }
    },

    // 7 : A forged CSRF token shows the 403 error page
    new class
    {
        public function Assert()
        {
            $result = ErrorPagesTestRequest::ForgedCsrf();
            $xpath = $result["xpath"];

            return $result["status"] === 403
                && $xpath->query("//h1[@class='error-msg']")->item(0)?->textContent === "Invalid token found."
                && $xpath->query("//body/h2")->item(0)?->textContent === "403";
        }
    },

    // 8 : The POST controller never runs with a forged token
    new class
    {
        public function Assert()
        {
            return !str_contains(ErrorPagesTestRequest::ForgedCsrf()["html"], "SAVED");
        }
    },

    // 9 : The error page escapes its message
    new class
    {
        public function Assert()
        {
            ob_start();
            (new ViewEngine())->TryGetFile("ErrorPage", ["msg" => "<b>x</b>", "code" => "500"]);
            $html = ob_get_clean();

            return str_contains($html, "&lt;b&gt;x&lt;/b&gt;") && !str_contains($html, "<b>x</b>");
        }
    },

];
