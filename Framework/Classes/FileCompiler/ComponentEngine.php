<?php

namespace Framework\Classes\FileCompiler;

class ComponentEngine extends FluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        return PATH_ROOT . "public/components/" . $filename . ".fx.php";
    }
}
