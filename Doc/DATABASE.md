# 🗄 Atlas — Database

[← Back to index](ATLAS.md) · [🧱 Core](CORE.md) · [🧩 Extra](EXTRA.md)

Atlas uses MySQL through PDO. The connection settings come from the `DB_*` constants in `Config/config.php` (see [Configuration](CORE.md#-configuration)).

## 🔌 Connection

The connection is made by `DatabaseUtility`:

```php
use Framework\Utility\DatabaseUtility;

$pdo = DatabaseUtility::EnsureDatabaseConnection();
```

- Connects to `DB_NAME` on `DB_HOST` with `DB_USER` / `DB_PASS`, using the `UTF8` charset.
- If the connection fails, the error is written to the error log with `error_log()`, the response code is set to `500` and the request ends. The error message is never shown to the user.

## 📄 Models

Extend the abstract `Model` class:

```php
namespace App\Models;

use Framework\Classes\Mvc\Model;

class WelcomeModel extends Model { }
```

- The constructor connects via `DatabaseUtility::EnsureDatabaseConnection()`.
- Exposes `$this->db` as a `QueryBuilder` instance for database operations.

Use a model from a controller:

```php
class UserController extends Controller
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }
}
```

Generate a model with `php Atlas create User -m`, or a model + controller + schema with `php Atlas create User -a`.

## 🔎 QueryBuilder

Fluent SQL abstraction with parameterized queries:

```php
// SELECT
$results = $this->db->table('users')
    ->select('id', 'name', 'email')
    ->where('active', '=', 1)
    ->orderBy('name', 'ASC')
    ->limit(10)
    ->offset(20)
    ->get();

// WHERE with the operator left out defaults to '='
$user = $this->db->table('users')->where('id', 5)->first();

// COUNT
$total = $this->db->table('users')->where('active', 1)->count();

// INSERT — returns the new id
$id = $this->db->table('users')->insert([
    'name' => 'John',
    'email' => 'john@example.com',
]);

// UPDATE (requires WHERE clause — throws RuntimeException without one)
$this->db->table('users')
    ->where('id', '=', 1)
    ->update(['name' => 'Jane']);

// DELETE (requires WHERE clause)
$this->db->table('users')
    ->where('id', '=', 1)
    ->delete();

// JOIN
$this->db->table('users')
    ->join('orders', 'users.id', '=', 'orders.user_id')
    ->select('users.name', 'orders.total')
    ->get();
```

**Methods:**

| Method | Returns | Description |
| --- | --- | --- |
| `table(string $table)` | `self` | Table to query |
| `select(array\|string ...$columns)` | `self` | Columns to select (defaults to `*`) |
| `where(string $column, $operator, $value = null)` | `self` | `AND` condition; with two arguments the operator is `=` |
| `orderBy(string $column, string $direction = 'asc')` | `self` | Sort order |
| `limit(int $limit)` / `offset(int $offset)` | `self` | Paging |
| `join(...)` / `leftJoin(...)` / `rightJoin(...)` | `self` | `($table, $first, $operator, $second)` |
| `get()` | `array` | All matching rows |
| `first()` | `?array` | First matching row or `null` |
| `count()` | `int` | Number of matching rows |
| `insert(array $data)` | `int` | Inserts a row, returns the last insert id |
| `update(array $data)` | `int` | Updates matching rows, returns the affected row count |
| `delete()` | `int` | Deletes matching rows, returns the affected row count |

**Safety features:**

- All values use prepared statements (SQL injection safe). Table and column names are **not** escaped — never pass user input as a column or table name.
- `DELETE` and `UPDATE` without a `WHERE` clause throw a `RuntimeException`.

## 🏗 Schemas (Migrations)

Schema files live in `App/Db/` (and `Modules/*/Db/`). Each file returns an anonymous class with an `Up()` and `Down()` method, which receive a `SchemaBuilder`:

```php
<?php

use Framework\Classes\Database\SchemaBuilder;

return new class {

    public function Up(SchemaBuilder $schema): void
    {
        $schema->create("users", [
            "id" => ["type" => "int", "unsigned", "auto_increment", "primary"],
            "name" => ["type" => "varchar", "length" => 255, "not_null", "unique"],
        ]);
    }

    public function Down(SchemaBuilder $schema)
    {
        $schema->drop("users");
    }
};
```

- `php Atlas create User -d` creates a schema file prefixed with a timestamp (`YmdHisu`), e.g. `20261219143052123456_create_table_users.php`.
- Schemas run in file name order — so in order of creation — across `App/Db/` and all modules.
- Run schemas are tracked in `App/Db/.schemas.json`, so `php Atlas db` only runs new ones.

### SchemaBuilder

```php
$schema = new SchemaBuilder($pdo);

$schema->create('users', [
    'id' => ['type' => 'int', 'primary', 'auto_increment', 'unsigned'],
    'name' => ['type' => 'varchar', 'length' => 100, 'not_null'],
    'email' => ['type' => 'varchar', 'length' => 255, 'unique', 'not_null'],
    'bio' => ['type' => 'text', 'default' => null],
    'created_at' => ['type' => 'datetime', 'default' => 'CURRENT_TIMESTAMP'],
]);

// 'foreign' only works in create(). The referenced table must already exist and the column types must match.
// on_delete and on_update are optional: cascade, set null, restrict or no action
$schema->create('posts', [
    'id' => ['type' => 'int', 'primary', 'auto_increment', 'unsigned'],
    'user_id' => [
        'type' => 'int',
        'unsigned',
        'not_null',
        'foreign' => ['table' => 'users', 'column' => 'id', 'on_delete' => 'cascade', 'on_update' => 'cascade'],
    ],
]);

$schema->addColumn('users', 'role', ['type' => 'varchar', 'length' => 50, 'default' => 'user'], 'email');
$schema->modifyColumn('users', 'name', ['type' => 'varchar', 'length' => 200, 'not_null']);

// Seed rows (values are bound as prepared statement parameters)
$schema->insert('users', [
    ['name' => 'Admin', 'email' => 'admin@example.com'],
    ['name' => 'Guest', 'email' => 'guest@example.com'],
]);

$schema->drop('users');
```

**Supported column types:** `int`, `bigint`, `bool`, `varchar`, `text`, `datetime`, `date`, `float`, `decimal` <br>
**Column flags:** `primary`, `auto_increment`, `unsigned`, `not_null`, `unique`, `default`, `foreign` <br>
`auto_increment` requires `primary`, otherwise a `RuntimeException` is thrown.

### Pretend mode & SQL log

Every statement the `SchemaBuilder` generates is recorded in a log. In **pretend mode** statements are only logged and never executed, which lets you see the SQL a schema produces without touching the database.

```php
// Pretend mode: pass true as second argument, or leave out the PDO connection entirely
$schema = new SchemaBuilder(null, true);

$schema->create('users', [...]);

$schema->getLog();        // string[] of generated SQL statements
$schema->isPretending();  // true
$schema->clearLog();
```

- The log is also filled when statements *are* executed, so `getLog()` can be used after a real run as well.
- Values from `insert()` are filled into the logged SQL for readability. Real execution always uses prepared statements.

## 💻 Database CLI Commands

```bash
php Atlas db                    # Run all pending schemas (offers to create the database if it doesn't exist)
php Atlas db:refresh            # Drop and recreate the database, clear Public/Uploads/, then run all schemas
php Atlas db:sql [schema]       # Print the SQL of a schema's Up() without running it
php Atlas db:sql [schema] -down # Print the SQL of a schema's Down() instead
```

**`db:refresh`** asks for confirmation (`y` or Enter) before wiping the database.

**`db:sql`** finds the schema by name: an exact file name (with or without `.php`) wins, otherwise any schema whose file name contains the given text is used. If more than one schema matches, the matches are listed and you need to be more specific.

```bash
$ php Atlas db:sql users

-- 20261219143052123456_create_table_users.php (up)

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ...
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Each statement ends with a single `;`, so the output can be pasted straight into a database client. `db:sql` does not mark the schema as run.

### SchemaEngine

The CLI commands use `SchemaEngine`, which can also be used directly:

- `RunUp(SchemaBuilder $builder)` — runs all pending schemas and marks them as run.
- `RunSchema(string $file, SchemaBuilder $builder, string $direction = 'up')` — runs one schema file (`'up'` or `'down'`) without marking it as run.
- `FindSchemas(string $name): string[]` — finds schema files by name (same matching rules as `db:sql`).
- `ClearRunSchemas()` — empties `App/Db/.schemas.json`.
