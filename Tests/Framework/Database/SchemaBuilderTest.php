<?php

// No database is needed: a SchemaBuilder without a PDO only records its SQL.

use Framework\Classes\Database\SchemaBuilder;

return [

    // 0 : A builder without a connection pretends
    new class
    {
        public function Assert()
        {
            return (new SchemaBuilder())->isPretending() === true;
        }
    },

    // 1 : create builds the full CREATE TABLE statement
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->create("posts", [
                "id"         => ["type" => "int", "primary", "auto_increment", "unsigned"],
                "title"      => ["type" => "varchar", "length" => 100, "not_null"],
                "slug"       => ["type" => "varchar", "unique"],
                "published"  => ["type" => "bool", "default" => false],
                "price"      => ["type" => "decimal", "precision" => "8,2", "default" => 0],
                "created_at" => ["type" => "datetime", "default" => "CURRENT_TIMESTAMP"],
                "user_id"    => ["type" => "int", "foreign" => ["table" => "users", "column" => "id", "on_delete" => "cascade"]],
            ]);

            $expected = "CREATE TABLE `posts` (\n"
                . "  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,\n"
                . "  `title` VARCHAR(100) NOT NULL,\n"
                . "  `slug` VARCHAR(255) NULL,\n"
                . "  `published` TINYINT(1) NULL DEFAULT 0,\n"
                . "  `price` DECIMAL(8,2) NULL DEFAULT 0,\n"
                . "  `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,\n"
                . "  `user_id` INT NULL,\n"
                . "  PRIMARY KEY (id),\n"
                . "  UNIQUE (`slug`),\n"
                . "  CONSTRAINT `fk_posts_user_id` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE\n"
                . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

            return $schema->getLog() === [$expected];
        }
    },

    // 2 : create maps bigint, text, date, float and decimal
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->create("types", [
                "a" => ["type" => "bigint"],
                "b" => ["type" => "text"],
                "c" => ["type" => "date"],
                "d" => ["type" => "float"],
                "e" => ["type" => "decimal"],
            ]);
            $sql = $schema->getLog()[0] ?? "";

            return str_contains($sql, "`a` BIGINT NULL")
                && str_contains($sql, "`b` TEXT NULL")
                && str_contains($sql, "`c` DATE NULL")
                && str_contains($sql, "`d` FLOAT NULL")
                && str_contains($sql, "`e` DECIMAL(10,2) NULL");
        }
    },

    // 3 : create quotes and escapes a string default
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->create("t", ["name" => ["type" => "varchar", "default" => "it's"]]);

            return str_contains($schema->getLog()[0] ?? "", "DEFAULT 'it\\'s'");
        }
    },

    // 4 : auto_increment without primary throws and logs nothing
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();

            try {
                $schema->create("t", ["id" => ["type" => "int", "auto_increment"]]);
            } catch (\RuntimeException $e) {
                return $schema->getLog() === [];
            }

            return false;
        }
    },

    // 5 : A column without a type throws
    new class
    {
        public function Assert()
        {
            try {
                (new SchemaBuilder())->create("t", ["id" => ["primary"]]);
            } catch (\InvalidArgumentException $e) {
                return true;
            }

            return false;
        }
    },

    // 6 : An unknown type throws
    new class
    {
        public function Assert()
        {
            try {
                (new SchemaBuilder())->create("t", ["id" => ["type" => "uuid"]]);
            } catch (\InvalidArgumentException $e) {
                return true;
            }

            return false;
        }
    },

    // 7 : A foreign key without a column throws
    new class
    {
        public function Assert()
        {
            try {
                (new SchemaBuilder())->create("t", ["user_id" => ["type" => "int", "foreign" => ["table" => "users"]]]);
            } catch (\InvalidArgumentException $e) {
                return true;
            }

            return false;
        }
    },

    // 8 : addColumn builds ALTER TABLE ... ADD COLUMN ... AFTER
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->addColumn("users", "age", ["type" => "int", "not_null"], "name");

            return ($schema->getLog()[0] ?? "") === "ALTER TABLE `users` ADD COLUMN `age` INT NOT NULL AFTER `name`";
        }
    },

    // 9 : modifyColumn builds ALTER TABLE ... MODIFY COLUMN
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->modifyColumn("users", "name", ["type" => "varchar", "length" => 50]);

            return ($schema->getLog()[0] ?? "") === "ALTER TABLE `users` MODIFY COLUMN `name` VARCHAR(50) NULL";
        }
    },

    // 10 : drop builds DROP TABLE IF EXISTS
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->drop("users");

            return ($schema->getLog()[0] ?? "") === "DROP TABLE IF EXISTS `users`";
        }
    },

    // 11 : insert logs one interpolated statement per row
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->insert("users", [
                ["name" => "Ann", "age" => 30, "admin" => true, "bio" => null],
                ["name" => "O'Brien", "age" => 41, "admin" => false, "bio" => "hi"],
            ]);

            return $schema->getLog() === [
                "INSERT INTO `users` (`name`, `age`, `admin`, `bio`) VALUES ('Ann', 30, 1, NULL)",
                "INSERT INTO `users` (`name`, `age`, `admin`, `bio`) VALUES ('O\\'Brien', 41, 0, 'hi')",
            ];
        }
    },

    // 12 : clearLog empties the log
    new class
    {
        public function Assert()
        {
            $schema = new SchemaBuilder();
            $schema->drop("users");
            $schema->clearLog();

            return $schema->getLog() === [];
        }
    },

];
