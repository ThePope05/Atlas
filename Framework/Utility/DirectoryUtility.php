<?php

namespace Framework\Utility;

class DirectoryUtility
{
    public static function CreateDirectoryIfNotExists(string $input_directory, bool $fromRoot = true)
    {
        $directory_to_check = ($fromRoot) ? __DIR__ . "/../../../" : "";
        $directory_to_check .= $input_directory;

        if (!is_dir($directory_to_check))
            mkdir($directory_to_check, 0777, true);
    }
}
