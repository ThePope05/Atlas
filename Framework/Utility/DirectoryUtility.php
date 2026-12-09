<?php

namespace Framework\Utility;

class DirectoryUtility
{
    public static function CreateDirectoryIfNotExists(string $input_directory, bool $fromRoot = true)
    {
        $directory_to_check = ($fromRoot) ? PATH_ROOT : "";
        $directory_to_check .= $input_directory;

        if (!is_dir($directory_to_check))
            mkdir($directory_to_check, 0777, true);
    }

    /**
     * PascalCase every folder in a path: "admin/user-settings" becomes "Admin/UserSettings".
     */
    public static function ToPascalPath(string $path): string
    {
        return join("/", array_map(
            fn($part) => str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $part))),
            explode("/", $path)
        ));
    }

    /**
     * PascalCase the folders of a file path, leaving the file name untouched:
     * "admin/userCard" becomes "Admin/userCard".
     */
    public static function ToPascalFilePath(string $path): string
    {
        $lastSlash = strrpos($path, "/");

        if ($lastSlash === false)
            return $path;

        return self::ToPascalPath(substr($path, 0, $lastSlash)) . substr($path, $lastSlash);
    }
}
