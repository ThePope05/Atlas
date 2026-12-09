<?php

namespace Framework\Classes\FileCompiler;

use Framework\Utility\DirectoryUtility;

class ViewEngine extends FluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        return PATH_ROOT . "Public/Views/" . DirectoryUtility::ToPascalFilePath($filename) . ".fx.php";
    }
}
