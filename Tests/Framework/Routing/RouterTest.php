<?php

// Requests are faked by setting $_SERVER / $_POST / $_SESSION and running the router with output buffering.
// The 404 and middleware-deny paths call exit, so they are tested in Tests/Framework/Pages/ErrorPagesTest.php.

use Framework\Classes\Mvc\Controller;
use Framework\Classes\Routing\Middleware;
use Framework\Classes\Routing\Route;
use Framework\Classes\Routing\Router;

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

class RouterTestController extends Controller
{
    public static array $middlewareLog = [];

    public function Index()
    {
        echo "index";
    }

    public function Users()
    {
        echo "users";
    }

    public function User()
    {
        echo "user";
    }

    public function Show($id = null, $tab = null)
    {
        echo "show:" . $id . ":" . $tab;
    }

    public function FormGet()
    {
        echo "form-get";
    }

    public function FormPost()
    {
        echo "form-post:" . ($_POST["name"] ?? "");
    }

    // Fakes a request to $uri on $router and returns what it printed
    public static function Request(Router $router, string $method, string $uri, array $post = [], array $session = []): string
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;
        $_POST = $post;
        $_SESSION = $session;

        http_response_code(500);
        ob_start();
        try {
            $router->ProcessUri();
        } finally {
            $body = ob_get_clean();
            $_POST = [];
            $_SESSION = [];
        }
        return $body;
    }
}

class RouterTestFirstMiddleware extends Middleware
{
    public function Handle(): bool
    {
        RouterTestController::$middlewareLog[] = "first";
        return true;
    }
}

class RouterTestSecondMiddleware extends Middleware
{
    public function Handle(): bool
    {
        RouterTestController::$middlewareLog[] = "second";
        return true;
    }
}

return [

    // 0 : GetUri strips the query string and trailing slash
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/users/5/?tab=posts";

            return (new Router())->GetUri() === "/users/5";
        }
    },

    // 1 : GetUri keeps the root as /
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/";

            return (new Router())->GetUri() === "/";
        }
    },

    // 2 : GetUri falls back to / without a REQUEST_URI
    new class
    {
        public function Assert()
        {
            unset($_SERVER['REQUEST_URI']);

            return (new Router())->GetUri() === "/";
        }
    },

    // 3 : A new Router becomes Route::$Router
    new class
    {
        public function Assert()
        {
            $router = new Router();

            return Route::$Router === $router;
        }
    },

    // 4 : Route::Get registers a route on the router
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/", [RouterTestController::class, "Index"]);

            ob_start();
            $router->LogRoutes();
            $log = ob_get_clean();

            return $log === "/ -> RouterTestController::Index\n";
        }
    },

    // 5 : GET / runs the controller and sets status 200
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/", [RouterTestController::class, "Index"]);
            $body = RouterTestController::Request($router, "GET", "/");

            return $body === "index" && http_response_code() === 200;
        }
    },

    // 6 : Route matching is case-insensitive
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/users", [RouterTestController::class, "Users"]);

            return RouterTestController::Request($router, "GET", "/USERS") === "users";
        }
    },

    // 7 : A route only matches on a full path segment (/user does not swallow /users)
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/user", [RouterTestController::class, "User"]);
            Route::Get("/users", [RouterTestController::class, "Users"]);

            return RouterTestController::Request($router, "GET", "/users") === "users";
        }
    },

    // 8 : Extra path segments are passed as parameters
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/show", [RouterTestController::class, "Show"]);

            return RouterTestController::Request($router, "GET", "/show/12/comments?x=1") === "show:12:comments";
        }
    },

    // 9 : The first registered matching route wins
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/users", [RouterTestController::class, "Users"]);
            Route::Get("/users", [RouterTestController::class, "Index"]);

            return RouterTestController::Request($router, "GET", "/users") === "users";
        }
    },

    // 10 : A GET request skips POST routes
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Post("/form", [RouterTestController::class, "FormPost"]);
            Route::Get("/form", [RouterTestController::class, "FormGet"]);

            return RouterTestController::Request($router, "GET", "/form") === "form-get";
        }
    },

    // 11 : A non-POST method is routed as GET
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/form", [RouterTestController::class, "FormGet"]);

            return RouterTestController::Request($router, "HEAD", "/form") === "form-get";
        }
    },

    // 12 : POST with a valid CSRF token runs the POST route
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Get("/form", [RouterTestController::class, "FormGet"]);
            Route::Post("/form", [RouterTestController::class, "FormPost"]);

            $body = RouterTestController::Request(
                $router,
                "POST",
                "/form",
                ["csrf_token" => "valid-token", "name" => "Ann"],
                [APP_NAME . "_CSRF_TOKEN" => "valid-token"]
            );

            return $body === "form-post:Ann" && http_response_code() === 200;
        }
    },

    // 13 : POST with a wrong CSRF token is rejected with the 403 error page
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Post("/form", [RouterTestController::class, "FormPost"]);

            $body = RouterTestController::Request(
                $router,
                "POST",
                "/form",
                ["csrf_token" => "wrong-token", "name" => "Ann"],
                [APP_NAME . "_CSRF_TOKEN" => "valid-token"]
            );

            return http_response_code() === 403
                && str_contains($body, "Invalid token found.")
                && !str_contains($body, "form-post");
        }
    },

    // 14 : POST without a CSRF token is rejected with 403 instead of crashing
    new class
    {
        public function Assert()
        {
            $router = new Router();
            Route::Post("/form", [RouterTestController::class, "FormPost"]);

            $warnings = [];
            set_error_handler(function ($severity, $message) use (&$warnings) {
                $warnings[] = $message;
                return true;
            });

            try {
                $body = RouterTestController::Request(
                    $router,
                    "POST",
                    "/form",
                    ["name" => "Ann"],
                    [APP_NAME . "_CSRF_TOKEN" => "valid-token"]
                );
            } catch (\Throwable $e) {
                return false;
            } finally {
                restore_error_handler();
            }

            return $warnings === [] && http_response_code() === 403 && !str_contains($body, "form-post");
        }
    },

    // 15 : Middlewares run in order before the controller
    new class
    {
        public function Assert()
        {
            RouterTestController::$middlewareLog = [];
            $router = new Router();
            Route::Get("/", [RouterTestController::class, "Index"], [RouterTestFirstMiddleware::class, RouterTestSecondMiddleware::class]);

            $body = RouterTestController::Request($router, "GET", "/");

            return RouterTestController::$middlewareLog === ["first", "second"] && $body === "index";
        }
    },

    // 16 : Middlewares only run for their own route
    new class
    {
        public function Assert()
        {
            RouterTestController::$middlewareLog = [];
            $router = new Router();
            Route::Get("/users", [RouterTestController::class, "Users"], [RouterTestFirstMiddleware::class]);
            Route::Get("/", [RouterTestController::class, "Index"]);

            RouterTestController::Request($router, "GET", "/");

            return RouterTestController::$middlewareLog === [];
        }
    },

];
