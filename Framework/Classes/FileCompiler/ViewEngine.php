<?php

namespace Framework\Classes\FileCompiler;

class ViewEngine extends FluxCompileEngine
{
    protected function getReadPath($filename): string
    {
        return PATH_ROOT . "public/views/" . $filename . ".fx.php";
    }
}
