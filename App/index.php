<?php
include __DIR__ . '/../vendor/autoload.php';
include __DIR__ . '/../Config/config.php';

use Framework\Classes\ModuleLoader\ModuleEngine;
use Framework\Classes\Routing\Router;

$router = new Router();
$moduleLoader = new ModuleEngine();

require "./routes.php";

$moduleLoader->LoadModules();

$router->ProcessUri();
