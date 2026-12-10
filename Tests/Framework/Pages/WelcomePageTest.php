<?php

// Renders the real "/" page in-process, the same way App/index.php does, without a server:
// fake the request globals, build the router from routes.php, run it with output buffering
// and check the captured HTML with DOMDocument.

use Framework\Classes\ModuleLoader\ModuleEngine;
use Framework\Classes\Routing\Router;

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

class WelcomePageTestPage
{
    private static array $pages = [];
    private static bool $modulesLoaded = false;

    // Renders GET $uri once and returns ["html" => ..., "status" => ..., "xpath" => DOMXPath]
    public static function Get(string $uri = "/"): array
    {
        if (isset(self::$pages[$uri]))
            return self::$pages[$uri];

        $_SERVER['REQUEST_METHOD'] = "GET";
        $_SERVER['REQUEST_URI'] = $uri;
        $_POST = [];
        $_SESSION = [];

        $router = new Router();
        require PATH_ROOT . "routes.php";
        if (!self::$modulesLoaded) {
            (new ModuleEngine())->LoadModules();
            self::$modulesLoaded = true;
        }

        http_response_code(500);
        ob_start();
        try {
            $router->ProcessUri();
        } finally {
            $html = ob_get_clean();
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html !== "" ? $html : "<html></html>");
        libxml_clear_errors();

        return self::$pages[$uri] = [
            "html"   => $html,
            "status" => http_response_code(),
            "xpath"  => new DOMXPath($dom),
        ];
    }
}

return [

    // 0 : GET / responds with 200
    new class
    {
        public function Assert()
        {
            return WelcomePageTestPage::Get()["status"] === 200;
        }
    },

    // 1 : GET / renders a full HTML document
    new class
    {
        public function Assert()
        {
            $html = WelcomePageTestPage::Get()["html"];

            return str_starts_with(ltrim($html), "<!DOCTYPE html>") && str_contains($html, "</html>");
        }
    },

    // 2 : The page title is HomePage
    new class
    {
        public function Assert()
        {
            $xpath = WelcomePageTestPage::Get()["xpath"];

            return $xpath->query("//head/title")->item(0)?->textContent === "HomePage";
        }
    },

    // 3 : The page links ./Css/style.css
    new class
    {
        public function Assert()
        {
            $xpath = WelcomePageTestPage::Get()["xpath"];

            return $xpath->query("//head/link[@rel='stylesheet' and @href='./Css/style.css']")->length === 1;
        }
    },

    // 4 : The WelcomeTitle component renders its heading
    new class
    {
        public function Assert()
        {
            $xpath = WelcomePageTestPage::Get()["xpath"];

            return $xpath->query("//body/h2")->item(0)?->textContent === "Welcome to";
        }
    },

    // 5 : The logo markup has 10 circles, 5 horizontal, and 24 banner panels
    new class
    {
        public function Assert()
        {
            $xpath = WelcomePageTestPage::Get()["xpath"];

            $circles = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' circle ')]")->length;
            $horizontal = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' horizontal ')]")->length;
            $panels = $xpath->query("//div[@class='text-banner']/div[@class='panel']")->length;

            return $circles === 10 && $horizontal === 5 && $panels === 24;
        }
    },

    // 6 : The documentation link opens safely in a new tab
    new class
    {
        public function Assert()
        {
            $link = WelcomePageTestPage::Get()["xpath"]->query("//body/a[@class='doc-link']")->item(0);

            return $link !== null
                && trim($link->textContent) === "Documentation"
                && $link->getAttribute("href") === "https://github.com/ThePope05/Atlas/blob/master/Doc/ATLAS.md"
                && $link->getAttribute("target") === "_blank"
                && str_contains($link->getAttribute("rel"), "noopener");
        }
    },

    // 7 : No uncompiled Flux or PHP is left in the page
    new class
    {
        public function Assert()
        {
            $html = WelcomePageTestPage::Get()["html"];

            return !str_contains($html, "@component") && !str_contains($html, "{{") && !str_contains($html, "<?");
        }
    },

    // 8 : The page is not the error page
    new class
    {
        public function Assert()
        {
            return !str_contains(WelcomePageTestPage::Get()["html"], "error-msg");
        }
    },

    // 9 : GET /?ref=test renders the same page
    new class
    {
        public function Assert()
        {
            return WelcomePageTestPage::Get("/?ref=test")["html"] === WelcomePageTestPage::Get("/")["html"];
        }
    },

];
