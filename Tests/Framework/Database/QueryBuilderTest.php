<?php

// No database is needed: a fake PDO records every statement instead of running it.

use Framework\Classes\Database\QueryBuilder;

class QueryBuilderTestStatement extends PDOStatement
{
    public array $rows = [];
    public int $rowCountResult = 0;
    public mixed $columnResult = 0;
    public ?array $params = null;

    public function execute(?array $params = null): bool
    {
        $this->params = $params;
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->columnResult;
    }

    public function rowCount(): int
    {
        return $this->rowCountResult;
    }
}

class QueryBuilderTestPdo extends PDO
{
    public array $queries = [];
    public array $statements = [];
    public array $nextRows = [];
    public int $nextRowCount = 0;
    public mixed $nextColumn = 0;

    public function __construct()
    {
        // No real connection
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $statement = new QueryBuilderTestStatement();
        $statement->rows = $this->nextRows;
        $statement->rowCountResult = $this->nextRowCount;
        $statement->columnResult = $this->nextColumn;

        $this->queries[] = $query;
        $this->statements[] = $statement;

        return $statement;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return "42";
    }

    public function LastQuery(): ?string
    {
        return end($this->queries) ?: null;
    }

    public function LastParams(): ?array
    {
        $statement = end($this->statements);
        return $statement ? $statement->params : null;
    }
}

return [

    // 0 : get builds SELECT * and returns the rows
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextRows = [["id" => 1], ["id" => 2]];
            $rows = (new QueryBuilder($pdo))->table("users")->get();

            return $pdo->LastQuery() === "SELECT * FROM users" && $rows === [["id" => 1], ["id" => 2]];
        }
    },

    // 1 : select accepts an array of columns
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("users")->select(["id", "name"])->get();

            return $pdo->LastQuery() === "SELECT id, name FROM users";
        }
    },

    // 2 : select accepts columns as separate arguments
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("users")->select("id", "email")->get();

            return $pdo->LastQuery() === "SELECT id, email FROM users";
        }
    },

    // 3 : where with two arguments uses = and binds the value
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("users")->where("id", 5)->get();

            return $pdo->LastQuery() === "SELECT * FROM users WHERE id = :w0"
                && $pdo->LastParams() === [":w0" => 5];
        }
    },

    // 4 : Multiple where calls are joined with AND and get their own parameters
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("users")->where("age", ">", 18)->where("name", "Bob")->get();

            return $pdo->LastQuery() === "SELECT * FROM users WHERE age > :w0 AND name = :w1"
                && $pdo->LastParams() === [":w0" => 18, ":w1" => "Bob"];
        }
    },

    // 5 : where values are bound, not concatenated into the SQL
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("users")->where("name", "x' OR '1'='1")->get();

            return !str_contains($pdo->LastQuery(), "OR '1'='1");
        }
    },

    // 6 : orderBy, limit and offset are added in order
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("posts")->orderBy("created_at", "desc")->orderBy("id")->limit(10)->offset(20)->get();

            return $pdo->LastQuery() === "SELECT * FROM posts ORDER BY created_at DESC, id ASC LIMIT 10 OFFSET 20";
        }
    },

    // 7 : join and leftJoin come before WHERE
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("posts")
                ->join("users", "users.id", "=", "posts.user_id")
                ->leftJoin("tags", "tags.post_id", "=", "posts.id")
                ->where("users.id", 1)
                ->get();

            return $pdo->LastQuery() === "SELECT * FROM posts INNER JOIN users ON users.id = posts.user_id LEFT JOIN tags ON tags.post_id = posts.id WHERE users.id = :w0";
        }
    },

    // 8 : rightJoin builds a RIGHT JOIN
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            (new QueryBuilder($pdo))->table("a")->rightJoin("b", "b.a_id", "=", "a.id")->get();

            return $pdo->LastQuery() === "SELECT * FROM a RIGHT JOIN b ON b.a_id = a.id";
        }
    },

    // 9 : first adds LIMIT 1 and returns the first row
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextRows = [["id" => 9]];
            $row = (new QueryBuilder($pdo))->table("users")->where("id", 9)->first();

            return $pdo->LastQuery() === "SELECT * FROM users WHERE id = :w0 LIMIT 1" && $row === ["id" => 9];
        }
    },

    // 10 : first returns null when nothing is found
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextRows = [];

            return (new QueryBuilder($pdo))->table("users")->first() === null;
        }
    },

    // 11 : count builds COUNT(*) and returns an int
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextColumn = "3";
            $count = (new QueryBuilder($pdo))->table("users")->where("active", 1)->count();

            return $pdo->LastQuery() === "SELECT COUNT(*) FROM users WHERE active = :w0" && $count === 3;
        }
    },

    // 12 : insert builds INSERT and returns the new id
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $id = (new QueryBuilder($pdo))->table("users")->insert(["name" => "Ann", "email" => "ann@example.test"]);

            return $pdo->LastQuery() === "INSERT INTO users (name, email) VALUES (:name, :email)"
                && $pdo->LastParams() === [":name" => "Ann", ":email" => "ann@example.test"]
                && $id === 42;
        }
    },

    // 13 : update builds UPDATE and returns the affected rows
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextRowCount = 1;
            $affected = (new QueryBuilder($pdo))->table("users")->where("id", 1)->update(["name" => "Bo"]);

            return $pdo->LastQuery() === "UPDATE users SET name = :u_name WHERE id = :w0"
                && $pdo->LastParams() === [":w0" => 1, ":u_name" => "Bo"]
                && $affected === 1;
        }
    },

    // 14 : update without WHERE throws and runs nothing
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();

            try {
                (new QueryBuilder($pdo))->table("users")->update(["name" => "Bo"]);
            } catch (\RuntimeException $e) {
                return count($pdo->queries) === 0;
            }

            return false;
        }
    },

    // 15 : delete builds DELETE and returns the affected rows
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $pdo->nextRowCount = 2;
            $affected = (new QueryBuilder($pdo))->table("users")->where("active", 0)->delete();

            return $pdo->LastQuery() === "DELETE FROM users WHERE active = :w0" && $affected === 2;
        }
    },

    // 16 : delete without WHERE throws and runs nothing
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();

            try {
                (new QueryBuilder($pdo))->table("users")->delete();
            } catch (\RuntimeException $e) {
                return count($pdo->queries) === 0;
            }

            return false;
        }
    },

    // 17 : The builder is reset after every query
    new class
    {
        public function Assert()
        {
            $pdo = new QueryBuilderTestPdo();
            $db = new QueryBuilder($pdo);
            $db->table("users")->select("id")->where("id", 1)->orderBy("id")->limit(5)->get();
            $db->table("posts")->get();

            return $pdo->LastQuery() === "SELECT * FROM posts" && $pdo->LastParams() === [];
        }
    },

];
