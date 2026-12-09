<?php

namespace Framework\Classes\FileCompiler;

use Framework\Utility\DirectoryUtility;

class ComponentEngine extends FluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        return PATH_ROOT . "Public/Components/" . DirectoryUtility::ToPascalFilePath($filename) . ".fx.php";
    }
}
