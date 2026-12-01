# Code Review — Commit `6ac5765`

**Commit:** `6ac5765243c51a4f75fd52b533b4529e635045ba`
**Date of review:** 2026-11-30

> Paths below use the current `Framework/` folder. At the time of the commit these files lived under `libraries/`; the folder was renamed afterwards (commit `124cf65`). All findings still apply after the rename.

## Summary

The commit introduces three real bugs, all in setup: views can fail on a fresh install, and existing checkouts crash until Composer is re-run. It also touched four older bugs without fixing them, and has one minor inconsistency.

| # | Severity | File | Issue |
|---|----------|------|-------|
| 1 | Introduced | `Framework/Utility/DirectoryUtility.php:9` | View cache folder is never created on a fresh install |
| 2 | Introduced | `Framework/Utility/DirectoryUtility.php:9` | `$fromRoot` resolves one folder above the project |
| 3 | Introduced | `composer.json:11` | Existing checkouts crash until `composer dump-autoload` is run |
| 4 | Pre-existing | `Framework/Classes/FileCompiler/CompileEngine.php:30` | Undefined `$view` in the catch block |
| 5 | Pre-existing | `Framework/Classes/Mvc/Model.php:25` | DB connection failure leaks the error and then crashes |
| 6 | Pre-existing | `Framework/Classes/ViewBase.php:21` | `redirect()` doesn't stop execution |
| 7 | Pre-existing | `Framework/Classes/Routing/Router.php:59` | A denied request can also render the 404 page |
| 8 | Minor | `Framework/Classes/FileCompiler/CompileEngine.php:21` | Cache file names are built two different ways |

---

## Bugs introduced in this commit

### 1. The view cache folder is never created on a fresh install

**File:** `Framework/Utility/DirectoryUtility.php:9`

`CompileEngine::$cachePath` is already a full path (`__DIR__ . "/../../../public/cache/compiled/"`), but `CreateDirectoryIfNotExists` (with the default `$fromRoot = true`) adds its own `__DIR__ . "/../../../"` in front of it. The callers are `CompileEngine::TryGetFile` and `FluxCompileEngine::TryGetFile`.

**Failure scenario:** Delete `public/cache/`, or clone the repo fresh, then request any view.
- On Windows the result is a path with `E:` in the middle, and `mkdir` fails with a warning.
- On Linux a stray nested folder is created outside the project.

Either way `public/cache/compiled/` is missing, `file_put_contents` fails, and including the compiled view throws. Every page breaks, including the 404 and 403 error pages.

**Fix:** pass `false` for `$fromRoot` in those calls, or have the utility leave full paths alone.

### 2. `$fromRoot` points one folder too high

**File:** `Framework/Utility/DirectoryUtility.php:9`

The file is only two levels deep (`Framework/Utility/`), but the prefix `__DIR__ . "/../../../"` goes up three levels. The pattern was copied from `Classes/FileCompiler/`, which is three levels deep. So "relative to root" actually lands in the folder above the project.

**Failure scenario:** `DirectoryUtility::CreateDirectoryIfNotExists('public/cache/compiled/')` creates `<parent-of-project>/public/cache/compiled/` instead of `<project>/public/cache/compiled/`. On a locked-down host the call fails.

**Fix:** use `__DIR__ . "/../../"`, or better, one constant for the project root.

### 3. Existing checkouts crash until Composer is re-run

**File:** `composer.json:11`

The commit adds a new autoload mapping for `Utility`, and the compile engines now depend on it. Because `vendor/` is gitignored, an existing checkout keeps the old autoloader, which has no entry for the new namespace. The `libraries` → `Framework` rename makes this more likely, since every namespace changed.

**Failure scenario:** Pull the commit into an existing checkout without running Composer, then hit any route. `FluxCompileEngine::TryGetFile` calls `DirectoryUtility` and PHP stops with "class not found".

**Fix:** document `composer dump-autoload` as a step after pulling, or add a script that runs it.

---

## Older bugs this commit touched but didn't fix

### 4. Undefined `$view` in the catch block

**File:** `Framework/Classes/FileCompiler/CompileEngine.php:30`

The catch block uses `$view`, which doesn't exist in `TryGetFile`. This commit edited the line and left a TODO instead of fixing it.

**Failure scenario:** A compiled asset throws when it is included. PHP raises "Undefined variable $view", and the exception says "Error returning file []", which hides which file failed.

**Fix:** use `$source_filename` in the message.

### 5. DB connection failure leaks the error and then crashes

**File:** `Framework/Classes/Mvc/Model.php:25`

When `new PDO` throws, the catch block only echoes `$e->getMessage()`. `$pdo` is never set, so `new QueryBuilder($pdo)` then throws a TypeError. The `if (!$pdo)` check never triggers, because the PDO constructor throws instead of returning a falsy value.

**Failure scenario:** The DB is down or `DB_PASS` is wrong. A model is created, and the visitor sees something like `SQLSTATE[HY000] [1045] Access denied for user 'x'@'host'`, followed by a fatal TypeError.

**Fix:** log the error, then rethrow it or return a 500. Never echo the message to the visitor.

### 6. `redirect()` doesn't stop execution

**File:** `Framework/Classes/ViewBase.php:21`

The method sets the `Location` header but never calls `exit`. It was moved into `ViewBase` unchanged, so middlewares now have the same problem as controllers.

**Failure scenario:** A middleware calls `$this->redirect('/login')` in `Handle()` and returns `true`. The protected controller action still runs, and its output is sent along with the redirect.

**Fix:** add `exit;` after `header(...)`, or give the method a `never` return type and document it.

### 7. A denied request can also render the 404 page

**File:** `Framework/Classes/Routing/Router.php:59`

When `RunMiddlewares()` fails, the loop uses `break` and falls through to the 404 code. Only the default `OnDeny()` exits.

**Failure scenario:** A middleware overrides `OnDeny()` to show a custom page and doesn't exit. The response contains the custom page, then the 404 page, with status 404.

**Fix:** use `return` instead of `break` after a failed middleware.

---

## Minor

### 8. Cache file names are built two different ways

**File:** `Framework/Classes/FileCompiler/CompileEngine.php:21`

`CompileEngine` hashes the bare filename (`md5($source_filename)`), while `FluxCompileEngine` hashes the full path (`md5($source)`). Both write to `public/cache/compiled/`, and the new shared `shouldFileCompile` keeps this split.

**Failure scenario:** Two different files with the same name (for example the same asset name in two modules) end up sharing a cache entry in the base engine, so one file's content is served for the other.

**Fix:** hash the full path in both engines.
