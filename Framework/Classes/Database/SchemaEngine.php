<?php

namespace Framework\Classes\Database;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Schema;

class SchemaEngine
{
    protected string $path = PATH_ROOT . "App/Db/.schemas.json";

    public function RunUp(SchemaBuilder $schemaBuilder): void
    {
        foreach ($this->getPendingSchemas() as $file) {
            $schema = require $file;

            if (!method_exists($schema, 'up'))
                throw new RuntimeException("Schema {$file} has no up()");

            $schema->up($schemaBuilder);

            $this->markAsRun($file);
        }
    }

    public function ClearRunSchemas(): void
    {
        file_put_contents(
            $this->path,
            json_encode([], JSON_PRETTY_PRINT)
        );
    }

    /**
     * Find schema files by name. An exact file name (with or without ".php") wins,
     * otherwise every schema whose file name contains $name is returned.
     *
     * @return string[]
     */
    public function FindSchemas(string $name): array
    {
        $name = strtolower(preg_replace('/\.php$/i', '', $name));
        $allSchemas = $this->getAllSchemas();

        $exact = array_values(array_filter(
            $allSchemas,
            fn($schema) => strtolower(basename($schema, '.php')) === $name
        ));

        if ($exact)
            return $exact;

        return array_values(array_filter(
            $allSchemas,
            fn($schema) => str_contains(strtolower(basename($schema, '.php')), $name)
        ));
    }

    /**
     * Run a single schema file against the builder without marking it as run.
     * Combine with a pretending SchemaBuilder to only generate the SQL.
     */
    public function RunSchema(string $file, SchemaBuilder $schemaBuilder, string $direction = 'up'): void
    {
        $schema = require $file;

        if (!method_exists($schema, $direction))
            throw new RuntimeException("Schema {$file} has no {$direction}()");

        $schema->{$direction}($schemaBuilder);
    }

    protected function getAllSchemas(): array
    {
        $allGeneralSchemas = glob('./App/Db/*.php');
        $allModuleSchemas = glob("./Modules/*/Db/*.php");
        $allSchemas = array_merge($allGeneralSchemas, $allModuleSchemas);
        usort($allSchemas, function ($a, $b) {
            return basename($a) <=> basename($b);
        });

        return $allSchemas;
    }

    protected function getPendingSchemas(): array
    {
        $executedSchemas = $this->getExecutedSchemas($this->path);
        $allSchemas = $this->getAllSchemas();

        return array_filter($allSchemas, function ($schema) use ($executedSchemas) {
            return !in_array($schema, $executedSchemas, true);
        });
    }

    protected function markAsRun(string $file)
    {
        $executedSchemas = $this->getExecutedSchemas($this->path);
        $executedSchemas[] = $file;

        file_put_contents(
            $this->path,
            json_encode(array_values(array_unique($executedSchemas)), JSON_PRETTY_PRINT)
        );
    }

    protected function getExecutedSchemas()
    {
        if (!file_exists($this->path))
            return [];

        $content = file_get_contents($this->path);
        return json_decode($content, true) ?? [];
    }
}
