<?php

namespace App\Http\Controllers\Vendor;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

trait RunsWorkbook
{
    // Artisan serve on Windows can resolve sys_get_temp_dir() to C:\Windows.
    // Disable Symfony's output pipes and use a private, per-request result file.
    private function excelResult(array $cmd, ?string $input = null): ?string
    {
        $dir = storage_path('app/private/excel/'.bin2hex(random_bytes(16)));
        if (! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Cannot create Excel workspace.');
        }
        $result = $dir.DIRECTORY_SEPARATOR.'result';
        try {
            $process = new Process([...$cmd, $result], base_path(), [
                'TMP' => $dir, 'TEMP' => $dir, 'TMPDIR' => $dir,
            ], $input, $input === null ? 20 : 60);
            $process->disableOutput();
            $process->run();

            return $process->isSuccessful() && is_file($result) ? file_get_contents($result) : null;
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
