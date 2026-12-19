# 🧩 Atlas — Extra

[← Back to index](ATLAS.md) · [🧱 Core](CORE.md) · [🗄 Database](DATABASE.md)

## 🧩 Module System

Self-contained modules live in `Modules/` and are configured via `Config/modules.json`:

```json
[
	{ "name": "BlogModule", "version": "0.1", "enabled": true },
	{ "name": "ShopModule", "version": "0.1", "enabled": false }
]
```

Create a module with `php Atlas create Blog -mod`. This copies the module template to `Modules/BlogModule/` and adds it to `Config/modules.json`:

```
Modules/BlogModule/
├── Controllers/
│   └── BlogModuleController.php
├── Components/
│   └── ModuleHeader.fx.php
├── Views/
│   └── index.fx.php
├── Scss/
│   └── BlogModuleStyles.scss
├── BlogModule.php            # Main class, Register() loads routes.php
├── module.json               # Module metadata ("main" names the main class)
└── routes.php                # Module routes
```

- On every request, `ModuleEngine` calls `Register()` on the main class of every enabled module.
- Each module has its own controllers, views, components, schemas (`Db/`), styles and route file.
- Module code uses the `Modules\{ModuleName}` namespace.
- Module controllers extend `ModuleController` instead of `Controller` and set `$moduleName`, so `view()` renders from the module's `Views/` folder:

```php
namespace Modules\BlogModule\Controllers;

use Framework\Classes\Mvc\ModuleController;

class BlogModuleController extends ModuleController
{
    protected string $moduleName = "BlogModule";

    public function Index()
    {
        $this->view("Index");
    }
}
```

- Render a module component from any view with `@component('ModuleHeader', 'BlogModule')`.
- Views and components of a disabled module render nothing.

## 💻 CLI Tool

The `Atlas` file in the project root is a CLI tool for scaffolding, migrations and running the dev server. It loads `Config/config.php` on startup, so all config constants are available to every command.

```bash
php Atlas dev                       # Start the dev server on DB_HOST:PORT using Config/php.ini
php Atlas create [name] [options]   # Scaffold template files
php Atlas db                        # Run pending schemas
php Atlas db:refresh                # Rebuild the database and run all schemas
php Atlas db:sql [schema] [-down]   # Print the SQL a schema generates, without running it
php Atlas routes:list               # List all registered routes
php Atlas cache:clear               # Delete all compiled Flux templates
php Atlas test                      # Run all tests in Tests/
php Atlas help                      # Show available commands
```

See [Database CLI Commands](DATABASE.md#-database-cli-commands) for details on the `db` commands.

### Scaffolding

Options for the `create` command (they can be combined):

```bash
-m                              # model
-v                              # view
-c                              # controller
-d                              # schema
-a                              # model + controller + schema
-mod                            # module
-mid                            # middleware
-comp                           # component
```

For example, `php Atlas create Post -a -v` creates `PostModel`, `PostController` (with the model already wired in), a `posts` schema and a `Post` view.

- Views and components can be created in subfolders: `php Atlas create admin/Dashboard -v` creates `Public/Views/Admin/Dashboard.fx.php` (folder names are converted to PascalCase).
- Table names are pluralized from the name (`post` → `posts`, `box` → `boxes`).

You can add another argument to create the files inside a specific module:

```bash
-mod=[name]
```

e.g. `php Atlas create Post -c -v -mod=BlogModule`.

## 🎨 SCSS Compilation

```bash
npm run dev     # Watch and compile SCSS
npm run build   # Compile once
```

- `Public/Scss/` compiles to `Public/Css/`.
- Every module's `Scss/` folder compiles to its own `Css/` folder.
- If a `tsconfig.json` exists in the project root, TypeScript is compiled (and watched) as well.

## 🧪 Testing

Run all tests with:

```bash
php Atlas test
```

`TestEngine` collects every `.php` file in `Tests/` (including subfolders). Each test file returns an array of objects with an `Assert()` method that returns `true` (passed) or `false` (failed):

```php
<?php

use Framework\Utility\DirectoryUtility;

return [

    // 0 : ToPascalPath converts kebab-case folders
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalPath("admin/user-settings") === "Admin/UserSettings";
        }
    },

];
```

Every test is reported as `Test {file}:{index}: PASSED` or `FAILED`, followed by the total number of failed tests. Mirror the framework structure in `Tests/` (e.g. `Tests/Framework/Utility/DirectoryUtilityTest.php`).

## 📝 Logging

`LoggingUtility` appends log lines to `Logs/Log.txt` in the project root (the folder is created automatically and is gitignored):

```php
use Framework\Utility\LoggingUtility;

LoggingUtility::Debug("Cache rebuilt");
LoggingUtility::Warn("Slow query on users");
LoggingUtility::Error("Payment provider unreachable");
```

Each line has the format `[TYPE][Y-m-d-H-i-s] message`, e.g. `[WARN][2026-12-19-14-30-52] Slow query on users`. The types come from the `LogTypes` enum (`Debug`, `Warning`, `Error`).

## 🛠 Global Helper Functions

Loaded by `router.php`, so they are available in every request, including Flux templates:

- `dd(mixed $values, bool $die = true)` — dumps a value inside `<pre>` tags and stops the request (pass `false` to continue).
- `isRoute(string $route): bool` — `true` when the current path equals `$route` (case-insensitive, trailing slash ignored). Also available as the `@isRoute` Flux directive.

## 🧰 Utility Classes

`Framework/Utility/` contains small static/instance helpers used by the framework:

- `CsrfUtility` — CSRF token creation and validation, see [CSRF Protection](CORE.md#-csrf-protection).
- `DatabaseUtility` — `EnsureDatabaseConnection()`, see [Connection](DATABASE.md#-connection).
- `DirectoryUtility`
    - `CreateDirectoryIfNotExists(string $dir, bool $fromRoot = true)` — creates a directory (relative to `PATH_ROOT` by default).
    - `ToPascalPath(string $path)` — PascalCases every folder: `admin/user-settings` → `Admin/UserSettings`.
    - `ToPascalFilePath(string $path)` — PascalCases the folders but keeps the file name: `admin/userCard` → `Admin/userCard`.
- `LoggingUtility` — `Debug()`, `Warn()`, `Error()`, see [Logging](#-logging).
