<?php

namespace Framework\Classes\Mvc;

use Exception;
use Framework\Constants\Compilable;

abstract class ModuleController extends Controller
{
    protected string $moduleName = "";

    protected function view(string $viewName, array $data = [])
    {
        $viewEngine = new \Framework\Classes\FileCompiler\ModuleViewEngine();
        $viewEngine->ModuleName = $this->moduleName;
        $viewEngine->TryGetFile($viewName, $data);
    }
}
