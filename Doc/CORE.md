# 🧱 Atlas — Core

[← Back to index](ATLAS.md) · [🗄 Database](DATABASE.md) · [🧩 Extra](EXTRA.md)

## 📁 Project Structure

```
Atlas/
├── App/
│   ├── Controllers/         # Application controllers
│   ├── Middlewares/         # Route protectors
│   ├── Models/              # Application models
│   ├── Db/                  # Application schemas (+ .schemas.json run log)
│   └── index.php            # App bootstrap (creates Router, loads modules, processes URI)
├── Config/
│   ├── config.php           # Loads .env and defines the config constants
│   ├── modules.json         # Module enable/disable configuration
│   └── php.ini              # PHP runtime settings used by the dev server
├── Framework/
│   ├── Classes/
│   │   ├── Database/        # QueryBuilder, SchemaBuilder, SchemaEngine
│   │   ├── FileCompiler/    # CompileEngine, FluxCompileEngine, View/Component engines, sass-watch.js
│   │   ├── ModuleLoader/    # ModuleEngine
│   │   ├── Mvc/             # Controller, Model, ModuleController abstracts
│   │   ├── Routing/         # Router, Route, Middleware
│   │   ├── Templates/       # Code generation templates for CLI scaffolding
│   │   ├── Testing/         # TestEngine (used by `php Atlas test`)
│   │   └── ViewBase.php     # Shared view() / redirect() for controllers and middlewares
│   ├── Constants/           # RouteActions & LogTypes enums, Compilable, GlobalFunctions
│   └── Utility/             # CsrfUtility, DatabaseUtility, DirectoryUtility, LoggingUtility
├── Logs/                    # Log.txt written by LoggingUtility (gitignored, auto-created)
├── Modules/                 # Self-contained application modules
├── Public/
│   ├── Cache/Compiled/      # Compiled Flux templates (auto-generated)
│   ├── Components/          # Flux components (*.fx.php)
│   ├── Views/               # Flux views (*.fx.php)
│   ├── Scss/                # SCSS sources
│   ├── Css/                 # Compiled stylesheets
│   ├── Images/              # Images
│   └── Js/                  # JavaScript
├── router.php               # Entry point: URL validation, rate limiting, then dispatches to App/
├── Tests/                   # Test files, run with `php Atlas test`
├── routes.php               # Route definitions
├── composer.json            # PSR-4 autoloading
├── package.json             # Node dependencies (SCSS)
├── .env.example             # Environment variable template
└── Atlas                    # CLI tool for scaffolding, migrations and the dev server
```

## 🔁 Request Lifecycle

1. **`router.php`** receives every request (PHP built-in server or web server rewrite).
2. If the request has an `HTTP_REFERER`, it is treated as a static asset request — the file is served directly via `CompileEngine`.
3. Otherwise, the URL is validated against a character whitelist and rate-limited via a session-based token bucket.
4. **`App/index.php`** is loaded — it loads `Config/config.php`, creates the `Router`, includes `routes.php`, loads modules via `ModuleEngine`, and calls `$router->ProcessUri()`.
5. The **Router** matches the URI against registered routes (exact match or segment-boundary prefix). On a match:
    1. All middlewares of the route are run in order. If one denies access, its `OnDeny()` is called and the request stops there.
    2. For `POST` routes, the CSRF token is validated. An invalid or missing token renders the `ErrorPage` view with a `403`.
    3. The controller is instantiated and the method is called with any extra path segments as arguments.
6. Controllers call `$this->view()` which compiles and renders Flux templates, or `$this->redirect()` for local redirects.

## 🔧 Configuration

### Environment Variables

Copy `.env.example` to `.env` in the project root:

```
DB_HOST=127.0.0.1
DB_USER=root
DB_PASS=
DB_NAME=atlas_test_db
APP_NAME=atlas_framework
URLROOT=http://localhost:
PORT=8000
```

`Config/config.php` loads `.env` automatically and defines a constant for each variable, falling back to defaults if a variable is missing.

| Constant | Default | Used for |
| --- | --- | --- |
| `DB_HOST` | `127.0.0.1` | Database host, also the host the dev server binds to |
| `DB_USER` | `root` | Database user |
| `DB_PASS` | *(empty)* | Database password |
| `DB_NAME` | `atlas_test_db` | Database name |
| `APP_NAME` | `atlas_framework` | Application name, used to namespace session keys (e.g. the CSRF token) |
| `URLROOT` | `http://localhost:` | Base URL |
| `PORT` | `8000` | Dev server port |
| `PATH_ROOT` | *(project root)* | Absolute path to the project root, with a trailing slash. Not read from `.env` |

Folder names are PascalCase (`App/`, `Config/`, `Public/Views/`, ...).

Use `PATH_ROOT` instead of `__DIR__ . '/../../'` style paths when building file paths inside the framework:

```php
$config = file_get_contents(PATH_ROOT . 'Config/modules.json');
```

**Important:** `.env` is gitignored. Never commit credentials.

> Because the CSRF token is stored under `APP_NAME`, give every Atlas project that runs on the same host its own `APP_NAME`.

### PHP Settings

`Config/php.ini` (used by `php Atlas dev`) sets:

- `error_reporting = E_ALL`
- `display_errors = Off` (errors logged, not shown to users)
- `log_errors = On`

## ⭕ Core Components

### Routing

Routes are registered in `routes.php` via static helpers on `Route`:

```php
use Framework\Classes\Routing\Route;
use App\Controllers\WelcomeController;
use App\Middlewares\AuthMiddleware;

Route::Get("/welcome", [WelcomeController::class, "WelcomePage"], [AuthMiddleware::class]);
Route::Post("/submit", [SomeController::class, "handleSubmit"]);
```

- Routes match by exact URI or segment boundary (e.g. `/welcome` matches `/welcome` and `/welcome/foo` but not `/welcomepage`).
- Extra path segments after the route URI are passed as arguments to the controller method.
- The third argument is optional, but must be an array. It is the list of middlewares to run before the route executes.
- Supported HTTP methods: `GET`, `POST` (via `RouteActions` enum).
- Every `POST` route requires a valid CSRF token — see [CSRF Protection](#-csrf-protection).
- If no route matches, the `ErrorPage` view is rendered with a `404`.

Run `php Atlas routes:list` to print all registered routes.

### Middlewares

A middleware extends `Middleware` and implements `Handle()`, which must return `true` or `false`:

- `true` gives the user access to the route; the next middleware runs.
- `false` denies access: `OnDeny()` is called and the route is not executed.

The default `OnDeny()` renders the `ErrorPage` view with a `403` and exits. Override it to change what happens on denial:

```php
namespace App\Middlewares;

use Framework\Classes\Routing\Middleware;

class AuthMiddleware extends Middleware
{
    public function Handle(): bool
    {
        return isset($_SESSION['user']);
    }

    public function OnDeny(): void
    {
        $this->redirect('/login');
    }
}
```

**Available methods:**

- `view(string $viewName, array $data = [])` — renders a Flux template from `Public/Views/`
- `redirect(string $url)` — local redirect only (paths starting with `/`, blocks `//` and external URLs). Ends the request after sending the `Location` header.

Generate a middleware with `php Atlas create Auth -mid`.

### Controllers

Extend the abstract `Controller` class:

```php
namespace App\Controllers;

use Framework\Classes\Mvc\Controller;

class WelcomeController extends Controller
{
    public function WelcomePage()
    {
        $this->view("Welcome", ["title" => "Hello"]);
    }
}
```

**Available methods:**

- `view(string $viewName, array $data = [])` — renders a Flux template from `Public/Views/`. Subfolders are allowed; folder names are converted to PascalCase, so `"admin/user-settings/Overview"` renders `Public/Views/Admin/UserSettings/Overview.fx.php`
- `redirect(string $url)` — local redirect only (paths starting with `/`, blocks `//` and external URLs). Ends the request after sending the `Location` header, so code after `redirect()` does not run.

Controllers inside a module extend `ModuleController` instead — see [Modules](EXTRA.md#-module-system).

For models and database access see [🗄 Database](DATABASE.md).

### Flux Template Engine

Views (`Public/Views/*.fx.php`) and components (`Public/Components/*.fx.php`) use the Flux syntax, which is compiled to PHP and cached in `Public/Cache/Compiled/`:

```html
<!-- Variable output (auto-escaped with htmlspecialchars) -->
<h1>{{ $title }}</h1>

<!-- Components (optionally from a module) -->
@component('header')
@component('sidebar', 'moduleName')

<!-- Loops -->
@foreach($items as $item)
    <p>{{ $item['name'] }}</p>
@endforeach

@for($i = 0; $i < 10; $i++)
    <p>{{ $i }}</p>
@endfor

<!-- Conditionals -->
@if($user['isAdmin'])
    <span>Admin</span>
@elseif($user['isEditor'])
    <span>Editor</span>
@else
    <span>User</span>
@endif

<!-- Only render when the current URL is /welcome -->
@isRoute('/welcome')
    <a class="active" href="/welcome">Welcome</a>
@endisRoute

<!-- CSRF token for forms -->
<form method="POST" action="/submit">
    @csrf
    <button type="submit">Send</button>
</form>
```

**Directives:**

| Directive | Description |
| --- | --- |
| `{{ $expr }}` | Echo, escaped via `htmlspecialchars()` with `ENT_QUOTES` and `UTF-8` |
| `@component('name')` | Render `Public/Components/name.fx.php` |
| `@component('name', 'Module')` | Render a component from `Modules/Module/Components/` |
| `@foreach(...)` / `@endforeach` | `foreach` loop |
| `@for(...)` / `@endfor` | `for` loop |
| `@if(...)` / `@elseif(...)` / `@else` / `@endif` | Conditionals |
| `@isRoute('/path')` / `@endisRoute` | Render only when the current path equals `/path` (case-insensitive, trailing slash ignored) |
| `@csrf` | Hidden `csrf_token` input for forms |

**Notes:**

- Templates are compiled once and cached. They are re-compiled only when the source file is modified. Run `php Atlas cache:clear` to force a recompile.
- The compiled file name is based on the full source path, so views and components with the same name in different folders or modules do not collide.
- Only the keys of the `$data` array passed to `view()` are available as variables inside the template.
- Components receive all variables that are defined in the template that renders them.
- View and component names may contain subfolders; the folder part is converted to PascalCase (`@component('admin/userCard')` renders `Public/Components/Admin/userCard.fx.php`). The file name itself is left as-is.
- Rendering a view or component that doesn't exist throws an exception.
- Errors while rendering are wrapped in an exception naming the source file (e.g. `Error rendering view [Welcome]`).

## 🛡 CSRF Protection

Every `POST` request is checked for a valid CSRF token before the controller runs.

**Forms:** add `@csrf` inside every form that posts to an Atlas route:

```html
<form method="POST" action="/profile/update">
    @csrf
    <input type="text" name="name">
    <button type="submit">Save</button>
</form>
```

`@csrf` outputs a hidden input named `csrf_token`.

**How it works:**

- The token is created with `random_bytes(32)` the first time it is requested, and stored in the session under `{APP_NAME}_CSRF_TOKEN`.
- The token stays the same for the whole session, so multiple tabs and forms keep working.
- On a `POST` route, the `Router` compares `$_POST['csrf_token']` with the session token using `hash_equals()` (timing-safe). On a missing or mismatched token the `ErrorPage` view is rendered with a `403` and the controller is not called.
- The check runs **after** the route's middlewares.

**JavaScript / AJAX:** send the token as a `csrf_token` field in the POST body. You can read it from a form rendered with `@csrf`, or create it in PHP:

```php
use Framework\Utility\CsrfUtility;

$token = (new CsrfUtility())->CreateCsrfToken();
```

**`CsrfUtility` methods:**

- `CreateCsrfToken(): string` — returns the session token, creating it if it doesn't exist yet.
- `CheckTokenIsValidCsrf(string $token): bool` — checks a token against the session token.
- `DeleteToken(string $token): void` — removes the session token, so a new one is created on the next `CreateCsrfToken()` call (e.g. after login/logout).

## 🔐 Security Notes

- **URL validation** uses a whitelist approach — only safe characters are allowed through. Double-encoding is blocked.
- **SQL injection** is prevented by parameterized queries in `QueryBuilder`.
- **XSS** is mitigated by automatic `htmlspecialchars()` escaping in `{{ }}` template output.
- **CSRF** is prevented by session-based tokens, validated on every `POST` route.
- **Open redirects** are blocked — `redirect()` only allows local paths.
- **Database errors** are logged with `error_log()` and answered with a plain `500`; connection details are never shown to the user.
- **Template rendering** only exposes the passed `$data` keys as variables.
- **Rate limiting** is session-based (token bucket, 100 tokens, 1/sec refill). Suitable for basic abuse prevention, not DDoS protection.
