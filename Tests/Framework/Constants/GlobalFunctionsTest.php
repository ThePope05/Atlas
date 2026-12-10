<?php

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

return [

    // 0 : isRoute matches the exact path
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/about";

            return isRoute("/about") === true;
        }
    },

    // 1 : isRoute ignores trailing slashes
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/about/";

            return isRoute("/about") === true && isRoute("/about/") === true;
        }
    },

    // 2 : isRoute is case-insensitive
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/About";

            return isRoute("/about") === true;
        }
    },

    // 3 : isRoute ignores the query string
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/about?tab=team";

            return isRoute("/about") === true;
        }
    },

    // 4 : isRoute does not match a sub path
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/about/team";

            return isRoute("/about") === false;
        }
    },

    // 5 : isRoute handles the root path
    new class
    {
        public function Assert()
        {
            $_SERVER['REQUEST_URI'] = "/";

            return isRoute("/") === true && isRoute("/about") === false;
        }
    },

    // 6 : isRoute treats a missing REQUEST_URI as the root
    new class
    {
        public function Assert()
        {
            unset($_SERVER['REQUEST_URI']);

            return isRoute("/") === true;
        }
    },

    // 7 : dd dumps the value inside <pre> without exiting when die is false
    new class
    {
        public function Assert()
        {
            ob_start();
            dd(["a" => 1], false);
            $output = ob_get_clean();

            return str_starts_with($output, "<pre>")
                && str_contains($output, '["a"]=>')
                && str_ends_with(trim($output), "</pre>");
        }
    },

];
