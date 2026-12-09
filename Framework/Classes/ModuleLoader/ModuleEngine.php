<?php

namespace Framework\Classes\ModuleLoader;

class ModuleEngine
{
    public function LoadModules()
    {
        if (!is_file(PATH_ROOT . 'Config/modules.json'))
            return;

        $config = json_decode(file_get_contents(PATH_ROOT . 'Config/modules.json'), true);
        $modules = null;

        foreach ($config as $data) {
            if (!$data['enabled']) continue;
            $name = $data["name"];

            $modulePath = "Modules/$name";
            $moduleMeta = json_decode(file_get_contents(PATH_ROOT . "$modulePath/module.json"), true);

            $class = "\\Modules\\$name\\" . $moduleMeta['main'];

            $modules[] = $class;
        }

        if (!isset($modules) || is_null($modules) || empty($modules))
            return;

        foreach ($modules as $module) {
            $module::register();
        }
    }
}
