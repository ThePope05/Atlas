<?php

use Framework\Classes\Mvc\Controller;

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

class ControllerTestController extends Controller
{
    public function ShowError(string $msg, string $code)
    {
        $this->view("ErrorPage", ["msg" => $msg, "code" => $code]);
    }

    public function ShowView(string $name)
    {
        $this->view($name);
    }

    public function GoTo(string $url)
    {
        $this->redirect($url);
    }

    // Returns true when GoTo($url) refuses the URL with an InvalidArgumentException
    public static function RefusesRedirect(string $url): bool
    {
        try {
            (new self())->GoTo($url);
        } catch (\InvalidArgumentException $e) {
            return true;
        }

        return false;
    }
}

return [

    // 0 : view renders a Flux view with its data
    new class
    {
        public function Assert()
        {
            ob_start();
            (new ControllerTestController())->ShowError("Custom message", "999");
            $html = ob_get_clean();

            return str_contains($html, '<h1 class="error-msg">Custom message</h1>') && str_contains($html, "<h2>999</h2>");
        }
    },

    // 1 : view renders Public/Views/Welcome.fx.php without data
    new class
    {
        public function Assert()
        {
            ob_start();
            (new ControllerTestController())->ShowView("Welcome");
            $html = ob_get_clean();

            return str_contains($html, "<title>HomePage</title>");
        }
    },

    // 2 : view throws when the view does not exist
    new class
    {
        public function Assert()
        {
            $thrown = false;

            set_error_handler(fn() => true);
            ob_start();
            try {
                (new ControllerTestController())->ShowView("ThisViewDoesNotExist");
            } catch (\Throwable $e) {
                $thrown = true;
            }
            ob_end_clean();
            restore_error_handler();

            $compiledMissing = "Public/Cache/Compiled/" . md5(PATH_ROOT . "Public/Views/ThisViewDoesNotExist.fx.php") . ".php";
            if (is_file($compiledMissing))
                unlink($compiledMissing);

            return $thrown;
        }
    },

    // 3 : redirect refuses an absolute URL
    new class
    {
        public function Assert()
        {
            return ControllerTestController::RefusesRedirect("https://evil.example/phish");
        }
    },

    // 4 : redirect refuses a protocol-relative URL
    new class
    {
        public function Assert()
        {
            return ControllerTestController::RefusesRedirect("//evil.example");
        }
    },

    // 5 : redirect refuses a path without a leading /
    new class
    {
        public function Assert()
        {
            return ControllerTestController::RefusesRedirect("dashboard");
        }
    },

    // 6 : redirect to a local path stops the request
    // redirect calls exit, so it runs in a child PHP process to keep the test runner alive.
    new class
    {
        public function Assert()
        {
            $childCode = '<?php
chdir(' . var_export(PATH_ROOT, true) . ');
require "vendor/autoload.php";
require "Config/config.php";
class RedirectController extends Framework\Classes\Mvc\Controller
{
    public function Go() { $this->redirect("/dashboard"); }
}
(new RedirectController())->Go();
echo "AFTER_REDIRECT";
';
            $process = proc_open([PHP_BINARY], [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pipes);
            fwrite($pipes[0], $childCode);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            return $exitCode === 0 && !str_contains($stdout, "AFTER_REDIRECT") && trim($stderr) === "";
        }
    },

];
