<?php

namespace Framework\Classes\FileCompiler;

use Exception;
use Framework\Utility\DirectoryUtility;

class ModuleViewEngine extends ModuleFluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        if ($this->ModuleName == "" || $this->ModuleName == null)
            throw new Exception("Module name not set");

        return PATH_ROOT . "Modules/" . $this->ModuleName . "/Views/" . DirectoryUtility::ToPascalFilePath($filename) . ".fx.php";
    }
}
