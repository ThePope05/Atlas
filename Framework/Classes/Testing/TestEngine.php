<?php

namespace Framework\Classes\Testing;

class TestEngine
{
    public function GetAllTests(string $path_root): array
    {
        $test_files = $this->scanFolder($path_root);

        return $test_files;
    }

    private function scanFolder(string $scan_path): array
    {
        $files_result = [];
        $files_to_add = [];
        $scan_result = array_diff(scandir($scan_path), array('..', '.'));

        foreach ($scan_result as $item) {
            if (!str_ends_with($item, ".php"))
                continue;

            if (!is_dir($scan_path . $item))
                array_push($files_to_add, $scan_path . $item);
            else
                $files_result = array_merge($files_result, $this->scanFolder($scan_path . $item . "/"));
        }

        $files_result = array_merge($files_result, $files_to_add);
        return $files_result;
    }
}
