<?php

namespace Framework\Classes\FileCompiler;

use Exception;
use Framework\Utility\DirectoryUtility;

class CompileEngine
{
    protected string $cachePath = __DIR__ . "/../../../public/cache/compiled/";

    // abstract 

    public function TryGetFile(string $source_filename)
    {
        DirectoryUtility::CreateDirectoryIfNotExists($this->cachePath);

        $source_file_path = $this->getReadPath($source_filename);
        $extension = pathinfo($source_filename, PATHINFO_EXTENSION);

        $compiled_file_path = $this->cachePath . md5($source_filename) . '.' . $extension;

        if ($this->shouldFileCompile($compiled_file_path, $source_file_path)) {
            $this->compile($source_file_path, $compiled_file_path);
        }

        try {
            include $compiled_file_path;
        } catch (\Throwable $e) {
            throw new Exception("Error returning file [$view]", 0, $e); // TODO: Check where $view comes from
        }
    }

    protected function getReadPath($filename): string
    {
        return __DIR__ . "/../../../" . $filename;
    }

    protected function compile(string $source_file_path, string $compiled_file_path)
    {
        $contents = file_get_contents($source_file_path);

        file_put_contents($compiled_file_path, $contents);
    }

    protected function shouldFileCompile(string $compiled_file_path, string $source_file_path): bool
    {
        return !file_exists($compiled_file_path) || filemtime($source_file_path) > filemtime($compiled_file_path);
    }
}
