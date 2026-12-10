<?php

// Every test works in its own temporary fake project, so App/Db and its .schemas.json are never touched.

use Framework\Classes\Database\SchemaBuilder;
use Framework\Classes\Database\SchemaEngine;

class SchemaEngineTestFixture
{
    // Builds a fake project with two app schemas and one module schema, moves into it,
    // runs $test with a SchemaEngine for it, then moves back and removes the project.
    public static function Run(callable $test): bool
    {
        $projectRoot = getcwd();
        $tempRoot = sys_get_temp_dir() . "/atlas_schema_test_" . bin2hex(random_bytes(4));
        mkdir($tempRoot . "/App/Db", 0777, true);
        mkdir($tempRoot . "/Modules/Blog/Db", 0777, true);

        file_put_contents($tempRoot . "/App/Db/2024_01_01_create_users.php", '<?php
use Framework\Classes\Database\SchemaBuilder;
return new class {
    public function up(SchemaBuilder $schema): void { $schema->create("users", ["id" => ["type" => "int", "primary", "auto_increment"]]); }
    public function down(SchemaBuilder $schema): void { $schema->drop("users"); }
};');

        file_put_contents($tempRoot . "/App/Db/2024_03_01_create_user_settings.php", '<?php
use Framework\Classes\Database\SchemaBuilder;
return new class {
    public function up(SchemaBuilder $schema): void { $schema->create("user_settings", ["id" => ["type" => "int", "primary"]]); }
};');

        file_put_contents($tempRoot . "/Modules/Blog/Db/2024_02_01_create_posts.php", '<?php
use Framework\Classes\Database\SchemaBuilder;
return new class {
    public function up(SchemaBuilder $schema): void { $schema->create("posts", ["id" => ["type" => "int", "primary"]]); }
    public function down(SchemaBuilder $schema): void { $schema->drop("posts"); }
};');

        $engine = new class($tempRoot . "/App/Db/.schemas.json") extends SchemaEngine {
            public function __construct(string $path)
            {
                $this->path = $path;
            }
        };

        chdir($tempRoot);
        try {
            return $test($engine, $tempRoot) === true;
        } catch (\Throwable $e) {
            return false;
        } finally {
            chdir($projectRoot);
            self::removeFolder($tempRoot);
        }
    }

    private static function removeFolder(string $path): void
    {
        foreach (array_diff(scandir($path), [".", ".."]) as $item) {
            $itemPath = $path . "/" . $item;
            is_dir($itemPath) ? self::removeFolder($itemPath) : unlink($itemPath);
        }
        rmdir($path);
    }
}

return [

    // 0 : FindSchemas returns an exact match only
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                $found = $engine->FindSchemas("2024_01_01_create_users");

                return count($found) === 1 && basename($found[0]) === "2024_01_01_create_users.php";
            });
        }
    },

    // 1 : FindSchemas ignores .php and case
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                $found = $engine->FindSchemas("2024_01_01_CREATE_USERS.php");

                return count($found) === 1 && basename($found[0]) === "2024_01_01_create_users.php";
            });
        }
    },

    // 2 : FindSchemas returns partial matches from app and modules in date order
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                $found = array_map('basename', $engine->FindSchemas("create_"));

                return $found === ["2024_01_01_create_users.php", "2024_02_01_create_posts.php", "2024_03_01_create_user_settings.php"];
            });
        }
    },

    // 3 : FindSchemas returns an empty list when nothing matches
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                return $engine->FindSchemas("does_not_exist") === [];
            });
        }
    },

    // 4 : RunSchema runs the given direction without marking it as run
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine, string $tempRoot) {
                $builder = new SchemaBuilder();
                $engine->RunSchema($engine->FindSchemas("create_posts")[0], $builder, "down");

                return $builder->getLog() === ["DROP TABLE IF EXISTS `posts`"]
                    && !file_exists($tempRoot . "/App/Db/.schemas.json");
            });
        }
    },

    // 5 : RunSchema throws when the schema has no such method
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                try {
                    $engine->RunSchema($engine->FindSchemas("create_user_settings")[0], new SchemaBuilder(), "down");
                } catch (\RuntimeException $e) {
                    return true;
                }

                return false;
            });
        }
    },

    // 6 : RunUp runs pending schemas in date order and records them
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine, string $tempRoot) {
                $builder = new SchemaBuilder();
                $engine->RunUp($builder);
                $log = $builder->getLog();
                $recorded = json_decode((string) @file_get_contents($tempRoot . "/App/Db/.schemas.json"), true);

                return count($log) === 3
                    && str_starts_with($log[0], "CREATE TABLE `users`")
                    && str_starts_with($log[1], "CREATE TABLE `posts`")
                    && str_starts_with($log[2], "CREATE TABLE `user_settings`")
                    && is_array($recorded) && count($recorded) === 3;
            });
        }
    },

    // 7 : RunUp skips schemas that already ran
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                $engine->RunUp(new SchemaBuilder());

                $builder = new SchemaBuilder();
                $engine->RunUp($builder);

                return $builder->getLog() === [];
            });
        }
    },

    // 8 : ClearRunSchemas makes every schema pending again
    new class
    {
        public function Assert()
        {
            return SchemaEngineTestFixture::Run(function (SchemaEngine $engine) {
                $engine->RunUp(new SchemaBuilder());
                $engine->ClearRunSchemas();

                $builder = new SchemaBuilder();
                $engine->RunUp($builder);

                return count($builder->getLog()) === 3;
            });
        }
    },

];
