<?php

namespace Framework\Classes\Routing;

use Framework\Constants\RouteActions;
use Framework\Utility\CsrfUtility;

class Router
{
    private array $routes = [];

    public function __construct()
    {
        Route::$Router = $this;
    }

    public function RegisterRoute(Route $route)
    {
        array_push($this->routes, $route);
    }

    public function LogRoutes()
    {
        foreach ($this->routes as $route) {
            echo $route->Uri . " -> " . $route->Class . "::" . $route->Method . "\n";
        }
    }

    public function ProcessUri()
    {
        $uri = $this->GetUri();

        $action = null;
        switch ($_SERVER['REQUEST_METHOD']) {
            case 'POST':
                $action = RouteActions::Post;
                break;
            default:
                $action = RouteActions::Get;
                break;
        }

        foreach ($this->routes as $route) {
            if ($route->Action != $action)
                continue;

            $routeUri = strtolower($route->Uri);
            $lowerUri = strtolower($uri);

            // Exact match, or the URI continues with a '/' (segment boundary)
            $isMatch = $lowerUri === $routeUri
                || str_starts_with($lowerUri, $routeUri . '/');

            if (!$isMatch)
                continue;

            $extra = trim(substr($uri, strlen($route->Uri)), '/');
            $params = $extra !== '' ? explode('/', $extra) : [];

            if (!$route->RunMiddlewares())
                return;

            if ($action == RouteActions::Post && isset($_POST["csrf_token"])) {
                $token = $_POST["csrf_token"] ?? "";
                $csrf = new CsrfUtility();
                $valid = $csrf->CheckTokenIsValidCsrf($token);

                if (!$valid) {
                    http_response_code(403);
                    $viewEngine = new \Framework\Classes\FileCompiler\ViewEngine();
                    $viewEngine->TryGetFile(
                        "ErrorPage",
                        [
                            "msg" => "Invalid token found.",
                            "code" => "403"
                        ]
                    );
                    return;
                }

                $csrf->DeleteToken($token);
            }

            $class = new $route->Class();
            http_response_code(200);
            call_user_func_array([$class, $route->Method], $params);
            return;
        }

        http_response_code(404);
        $viewEngine = new \Framework\Classes\FileCompiler\ViewEngine();
        $viewEngine->TryGetFile(
            "ErrorPage",
            [
                "msg" => "Oops, this page can't be found!",
                "code" => "404"
            ]
        );
        exit;
    }

    public function GetUri()
    {
        if (isset($_SERVER['REQUEST_URI'])) {
            $url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $url = rtrim($url, '/');

            return $url ?: '/';
        } else {
            return '/';
        }
    }
}
