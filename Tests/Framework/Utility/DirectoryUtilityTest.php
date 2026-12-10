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

    // 1 : ToPascalPath converts snake_case folders
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalPath("blog_posts/draft_items") === "BlogPosts/DraftItems";
        }
    },

    // 2 : ToPascalPath leaves PascalCase untouched
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalPath("Admin/UserSettings") === "Admin/UserSettings";
        }
    },

    // 3 : ToPascalPath converts a single segment
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalPath("welcome") === "Welcome";
        }
    },

    // 4 : ToPascalFilePath converts the folders but keeps the file name as-is
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalFilePath("admin/user-settings/userCard") === "Admin/UserSettings/userCard";
        }
    },

    // 5 : ToPascalFilePath without a folder returns the input
    new class
    {
        public function Assert()
        {
            return DirectoryUtility::ToPascalFilePath("welcome-page") === "welcome-page";
        }
    },

    // 6 : CreateDirectoryIfNotExists creates nested folders
    new class
    {
        public function Assert()
        {
            $tempDir = sys_get_temp_dir() . "/atlas_dir_test_" . bin2hex(random_bytes(4));
            DirectoryUtility::CreateDirectoryIfNotExists($tempDir . "/a/b/c", false);
            $result = is_dir($tempDir . "/a/b/c");

            @rmdir($tempDir . "/a/b/c");
            @rmdir($tempDir . "/a/b");
            @rmdir($tempDir . "/a");
            @rmdir($tempDir);

            return $result;
        }
    },

    // 7 : CreateDirectoryIfNotExists is safe on an existing folder
    new class
    {
        public function Assert()
        {
            $tempDir = sys_get_temp_dir() . "/atlas_dir_test_" . bin2hex(random_bytes(4));
            DirectoryUtility::CreateDirectoryIfNotExists($tempDir . "/a", false);

            $result = false;
            try {
                DirectoryUtility::CreateDirectoryIfNotExists($tempDir . "/a", false);
                $result = is_dir($tempDir . "/a");
            } catch (\Throwable $e) {
                $result = false;
            }

            @rmdir($tempDir . "/a");
            @rmdir($tempDir);

            return $result;
        }
    },

];
