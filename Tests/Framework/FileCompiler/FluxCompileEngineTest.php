<?php

// Templates are written to a temporary folder per test. Their compiled copies in Public/Cache/Compiled are removed afterwards.

use Framework\Classes\FileCompiler\CompileEngine;
use Framework\Classes\FileCompiler\ComponentEngine;
use Framework\Classes\FileCompiler\FluxCompileEngine;
use Framework\Classes\FileCompiler\ViewEngine;

require_once PATH_ROOT . "Framework/Constants/GlobalFunctions.php";

class FluxCompileEngineTestTemplates
{
    public string $dir;
    public CompileEngine $engine;

    // $plain = true reads files as-is with CompileEngine instead of compiling them with Flux
    public function __construct(bool $plain = false)
    {
        $this->dir = sys_get_temp_dir() . "/atlas_flux_test_" . bin2hex(random_bytes(4));
        mkdir($this->dir);

        $this->engine = $plain
            ? new class($this->dir) extends CompileEngine {
                public function __construct(private string $dir) {}

                protected function getReadPath($filename): string
                {
                    return $this->dir . "/" . $filename;
                }
            }
            : new class($this->dir) extends FluxCompileEngine {
                public function __construct(private string $dir) {}

                protected function getReadPath($filename): string
                {
                    return $this->dir . "/" . $filename . ".fx.php";
                }
            };
    }

    public function Write(string $file, string $contents): string
    {
        $path = $this->dir . "/" . $file;
        file_put_contents($path, $contents);
        return $path;
    }

    public function Render(string $name, array $data = []): string
    {
        ob_start();
        try {
            $this->engine->TryGetFile($name, $data);
        } finally {
            $html = ob_get_clean();
        }
        return $html;
    }

    public function Remove(): void
    {
        foreach (glob($this->dir . "/*") as $file) {
            foreach (glob("Public/Cache/Compiled/" . md5($file) . "*") as $compiled)
                unlink($compiled);
            unlink($file);
        }
        rmdir($this->dir);
    }

    // Writes one template, renders it once per data set and cleans everything up
    public static function RenderTemplate(string $template, array ...$dataSets): array
    {
        $templates = new self();
        $templates->Write("template.fx.php", $template);

        $results = [];
        try {
            foreach ($dataSets ?: [[]] as $data)
                $results[] = $templates->Render("template", $data);
        } finally {
            $templates->Remove();
        }
        return $results;
    }
}

return [

    // 0 : {{ }} echoes a variable
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("<p>{{ \$name }}</p>", ["name" => "Atlas"]);

            return $html === "<p>Atlas</p>";
        }
    },

    // 1 : {{ }} escapes HTML and quotes
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("<p>{{ \$name }}</p>", ["name" => "<script>alert('x')</script>"]);

            return $html === "<p>&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;</p>";
        }
    },

    // 2 : {{ }} runs an expression and drops a trailing semicolon
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("{{ strtoupper(\$name); }}", ["name" => "atlas"]);

            return $html === "ATLAS";
        }
    },

    // 3 : @if, @elseif and @else pick the right branch
    new class
    {
        public function Assert()
        {
            $results = FluxCompileEngineTestTemplates::RenderTemplate(
                "@if (\$n > 10)\nbig\n@elseif (\$n > 5)\nmedium\n@else\nsmall\n@endif\n",
                ["n" => 20],
                ["n" => 7],
                ["n" => 1]
            );

            return array_map('trim', $results) === ["big", "medium", "small"];
        }
    },

    // 4 : @foreach loops over the items
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate(
                "@foreach (\$items as \$item)\n<li>{{ \$item }}</li>\n@endforeach\n",
                ["items" => ["a", "b", "<c>"]]
            );

            return preg_replace('/\s+/', '', $html) === "<li>a</li><li>b</li><li>&lt;c&gt;</li>";
        }
    },

    // 5 : @for loops the given number of times
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("@for (\$i = 1; \$i <= 3; \$i++)\n{{ \$i }}\n@endfor\n");

            return preg_replace('/\s+/', '', $html) === "123";
        }
    },

    // 6 : @isRoute only shows its content on the matching route
    new class
    {
        public function Assert()
        {
            $templates = new FluxCompileEngineTestTemplates();
            $templates->Write("isroute.fx.php", "@isRoute('/about/')\nactive\n@endisRoute\n");

            try {
                $_SERVER['REQUEST_URI'] = "/about";
                $onRoute = trim($templates->Render("isroute"));

                $_SERVER['REQUEST_URI'] = "/contact";
                $offRoute = trim($templates->Render("isroute"));
            } finally {
                $templates->Remove();
            }

            return $onRoute === "active" && $offRoute === "";
        }
    },

    // 7 : @csrf renders a hidden input with the session token
    new class
    {
        public function Assert()
        {
            $_SESSION = [];
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("<form>@csrf</form>");
            $sessionToken = $_SESSION[APP_NAME . "_CSRF_TOKEN"] ?? "(none)";

            return str_contains($html, '<input type="hidden" name="csrf_token" value="' . $sessionToken . '">');
        }
    },

    // 8 : @csrf is left alone inside other text, such as an email address
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("<p>mail me at admin@csrfhost.test</p>");

            return $html === "<p>mail me at admin@csrfhost.test</p>";
        }
    },

    // 9 : @component renders the component from Public/Components in place
    new class
    {
        public function Assert()
        {
            [$html] = FluxCompileEngineTestTemplates::RenderTemplate("<main>@component('WelcomeTitle')</main>");

            return str_starts_with($html, "<main>")
                && str_contains($html, "<h2>Welcome to</h2>")
                && str_contains($html, 'class="perspective-box"');
        }
    },

    // 10 : A changed template is compiled again
    new class
    {
        public function Assert()
        {
            $templates = new FluxCompileEngineTestTemplates();

            try {
                $templates->Write("recompile.fx.php", "first");
                $first = $templates->Render("recompile");

                $path = $templates->Write("recompile.fx.php", "second");
                touch($path, time() + 10);
                $second = $templates->Render("recompile");
            } finally {
                $templates->Remove();
            }

            return $first === "first" && $second === "second";
        }
    },

    // 11 : A failing template throws an exception naming the view
    new class
    {
        public function Assert()
        {
            $templates = new FluxCompileEngineTestTemplates();
            $templates->Write("broken.fx.php", "<?php throw new RuntimeException('boom'); ?>");

            try {
                $templates->Render("broken");
            } catch (\Exception $e) {
                return str_contains($e->getMessage(), "[broken]") && $e->getPrevious()?->getMessage() === "boom";
            } finally {
                $templates->Remove();
            }

            return false;
        }
    },

    // 12 : ViewEngine renders a view from Public/Views with data
    new class
    {
        public function Assert()
        {
            ob_start();
            (new ViewEngine())->TryGetFile("ErrorPage", ["msg" => "Nope", "code" => "418"]);
            $html = ob_get_clean();

            return str_contains($html, '<h1 class="error-msg">Nope</h1>') && str_contains($html, "<title>418</title>");
        }
    },

    // 13 : ComponentEngine renders a component from Public/Components
    new class
    {
        public function Assert()
        {
            ob_start();
            (new ComponentEngine())->TryGetFile("WelcomeTitle", []);
            $html = ob_get_clean();

            return str_starts_with($html, "<h2>Welcome to</h2>");
        }
    },

    // 14 : CompileEngine includes a file without Flux compilation
    new class
    {
        public function Assert()
        {
            $templates = new FluxCompileEngineTestTemplates(true);
            $templates->Write("plain.txt", "{{ not compiled }} @if");

            try {
                $html = $templates->Render("plain.txt");
            } finally {
                $templates->Remove();
            }

            return $html === "{{ not compiled }} @if";
        }
    },

];
