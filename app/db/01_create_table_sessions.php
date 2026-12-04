<?php

use Framework\Classes\Database\SchemaBuilder;

return new class {

    public function Up(SchemaBuilder $schema): void
    {
        $schema->create("sessions", [
            "token" => [
                "type" => "varchar",
                'primary',
            ],
            "created_at" => [
                "type" => "datetime",
                "default" => "CURRENT_TIMESTAMP"
            ]
        ]);
    }

    public function Down(SchemaBuilder $schema)
    {
        $schema->drop("sessions");
    }
};
