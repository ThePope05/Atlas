<?php

namespace Framework\Classes\FileCompiler;

use Exception;
use Framework\Utility\DirectoryUtility;

class FluxCompileEngine extends CompileEngine
{
    public function TryGetFile(string $source_filename, array $data = [])
    {
        DirectoryUtility::CreateDirectoryIfNotExists($this->cachePath);

        $source_file_path = $this->getReadPath($source_filename);

        $compiled_file_path = $this->cachePath . md5($source_file_path) . '.php';

        if ($this->shouldFileCompile($compiled_file_path, $source_file_path))
            $this->compile($source_file_path, $compiled_file_path);

        try {
            if (!is_file($source_file_path))
                throw new Exception("View doesn't exist");

            $this->render($compiled_file_path, $data);
        } catch (\Throwable $e) {
            throw new Exception("Error rendering view [$source_filename]", 0, $e);
        }
    }

    protected function render(string $__file, array $__data): void
    {
        extract($__data, EXTR_SKIP);
        include $__file;
    }

    protected function compile(string $source_file_path, string $compiled_file_path)
    {
        $contents = file_get_contents($source_file_path);

        $contents = preg_replace_callback(
            '/{{\s*(.+?)\s*}}/',
            function ($m) {
                $expr = rtrim(trim($m[1]), ';');
                return "<?= htmlspecialchars($expr, ENT_QUOTES, 'UTF-8') ?>";
            },
            $contents
        );


        $contents = preg_replace_callback(
            '/@component\(\s*([\'"])([^\'"]+)\1(?:\s*,\s*([\'"])([^\'"]+)\3)?\s*\)/',
            fn($m) => "<?php"
                . ((!isset($m[4]) || $m[4] == '') ? "
                \$componentEngineInstance = new Framework\Classes\FileCompiler\ComponentEngine();
                \$componentEngineInstance->TryGetFile('{$m[2]}', get_defined_vars()); "
                    : "
                \$componentEngineInstance = new Framework\Classes\FileCompiler\ModuleComponentEngine();
                \$componentEngineInstance->ModuleName = '{$m[4]}';
                \$componentEngineInstance->TryGetFile('{$m[2]}', get_defined_vars());") .
                "\n ?>",
            $contents
        );

        $contents = preg_replace(
            '/@foreach\s*\((.+?)\)/',
            '<?php foreach ($1): ?>',
            $contents
        );

        $contents = preg_replace(
            '/@endforeach/',
            '<?php endforeach; ?>',
            $contents
        );

        $contents = preg_replace(
            '/@for\s*\((.+?)\)/',
            '<?php for ($1): ?>',
            $contents
        );

        $contents = preg_replace(
            '/@endfor/',
            '<?php endfor; ?>',
            $contents
        );

        $contents = preg_replace_callback(
            '/@isRoute\s*\(\s*([\'"])([^\'"]+)\1\s*\)/',
            function ($m) {
                $route = rtrim($m[2], '/') ?: '/';
                return "<?php if (isRoute('$route')): ?>";
            },
            $contents
        );

        $contents = preg_replace(
            '/@endisRoute/',
            '<?php endif; ?>',
            $contents
        );

        $contents = preg_replace(
            '/@if\s*\((.*)\)/',
            '<?php if ($1): ?>',
            $contents
        );

        $contents = preg_replace(
            '/@elseif\s*\((.*)\)/',
            '<?php elseif ($1): ?>',
            $contents
        );

        $contents = preg_replace(
            '/@else/',
            '<?php else: ?>',
            $contents
        );

        $contents = preg_replace(
            '/@endif/',
            '<?php endif; ?>',
            $contents
        );


        $contents = preg_replace(
            '/(?<![\w@])@csrf(?!\w)/',
            '
            <?php $csrf = new Framework\Utility\CsrfUtility(); ?>
            <input type="hidden" name="csrf_token" value="<?= $csrf->CreateCsrfToken() ?>">
            ',
            $contents
        );

        file_put_contents($compiled_file_path, $contents);
    }
}
