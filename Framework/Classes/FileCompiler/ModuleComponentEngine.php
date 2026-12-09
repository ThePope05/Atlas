<?php

namespace Framework\Classes\FileCompiler;

use Exception;
use Framework\Utility\DirectoryUtility;

class ModuleComponentEngine extends ModuleFluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        if ($this->ModuleName == "" || $this->ModuleName == null)
            throw new Exception("Module name not set");

        return PATH_ROOT . "Modules/" . $this->ModuleName . "/Components/" . DirectoryUtility::ToPascalFilePath($filename) . ".fx.php";
    }
}
