<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;

class CountLines extends Command
{
    protected $signature = 'count:lines 
                            {--path= : Ruta base desde donde contar (por defecto usa base_path())}';

    protected $description = 'Cuenta líneas físicas y lógicas en el backend de Laravel, descartando vendor y carpetas ocultas';

    protected $extensions = ['php', 'blade.php', 'js', 'css', 'json'];

    public function handle()
    {
        $baseDir = $this->option('path') 
                   ? realpath($this->option('path')) 
                   : base_path();

        if (! is_dir($baseDir)) {
            $this->error("La ruta especificada no existe: {$baseDir}");
            return 1;
        }

        $this->info("Iniciando conteo en: $baseDir\n");

        $totalPhysical  = 0;
        $totalLogical   = 0;
        $filesCounted   = 0;

        $finder = new Finder();
        $finder
            ->files()
            ->in($baseDir)
            ->name('/\.(' . implode('|', array_map('preg_quote', $this->extensions)) . ')$/i')
            ->exclude('vendor')
            ->exclude('node_modules')
            ->filter(function (\SplFileInfo $file) {
                $parts = explode(DIRECTORY_SEPARATOR, $file->getRelativePath());
                foreach ($parts as $segment) {
                    if (strlen($segment) > 1 && $segment[0] === '.') {
                        return false;
                    }
                }
                return true;
            });

        foreach ($finder as $file) {
            $filesCounted++;

            $contents = @file_get_contents($file->getRealPath());
            if ($contents === false) {
                $this->warn("  [⚠] No se pudo leer: " . $file->getRealPath());
                continue;
            }

            $lines = preg_split("/\r\n|\n|\r/", $contents);
            $physicalCount = count($lines);
            $logicalCount  = $this->countLogicalLines($lines, $file->getRelativePathname());

            $totalPhysical  += $physicalCount;
            $totalLogical   += $logicalCount;
        }

        $this->line("-------------------------------------");
        $this->info("Archivos analizados: $filesCounted");
        $this->info("Total de líneas físicas: $totalPhysical");
        $this->info("Total de líneas lógicas: $totalLogical");
        $this->line("-------------------------------------");

        return 0;
    }

    protected function countLogicalLines(array $lines, string $relativePathName): int
    {
        $logical = 0;
        $insideBlockComment = false;

        $extension = pathinfo($relativePathName, PATHINFO_EXTENSION);
        if (substr($relativePathName, -9) === 'blade.php') {
            $extension = 'blade.php';
        }

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);

            if (!$insideBlockComment && preg_match('/^\/\*/', $trimmed)) {
                $insideBlockComment = true;
                if (preg_match('/\*\/$/', $trimmed) && strlen($trimmed) > 4) {
                    $insideBlockComment = false;
                }
                continue;
            }

            if ($insideBlockComment) {
                if (preg_match('/\*\/$/', $trimmed)) {
                    $insideBlockComment = false;
                }
                continue;
            }

            if ($extension === 'php') {
                if (strpos($trimmed, '//') === 0 || strpos($trimmed, '#') === 0) {
                    continue;
                }
            }

            if ($extension === 'blade.php') {
                if (strpos($trimmed, '{{--') === 0 && substr($trimmed, -3) === '--}') {
                    continue;
                }
                if (!$insideBlockComment && strpos($trimmed, '{{--') === 0) {
                    $insideBlockComment = true;
                    if (substr($trimmed, -3) === '--}') {
                        $insideBlockComment = false;
                    }
                    continue;
                }
                if ($insideBlockComment) {
                    if (substr($trimmed, -3) === '--}') {
                        $insideBlockComment = false;
                    }
                    continue;
                }
            }

            if ($extension === 'js') {
                if (strpos($trimmed, '//') === 0) {
                    continue;
                }
                if (!$insideBlockComment && preg_match('/^\/\*/', $trimmed)) {
                    $insideBlockComment = true;
                    if (preg_match('/\*\/$/', $trimmed) && strlen($trimmed) > 4) {
                        $insideBlockComment = false;
                    }
                    continue;
                }
                if ($insideBlockComment) {
                    if (preg_match('/\*\/$/', $trimmed)) {
                        $insideBlockComment = false;
                    }
                    continue;
                }
            }

            if ($extension === 'css' || $extension === 'scss') {
                if (strpos($trimmed, '/*') === 0) {
                    $insideBlockComment = true;
                    if (substr($trimmed, -2) === '*/' && strlen($trimmed) > 4) {
                        $insideBlockComment = false;
                    }
                    continue;
                }
                if ($insideBlockComment) {
                    if (substr($trimmed, -2) === '*/') {
                        $insideBlockComment = false;
                    }
                    continue;
                }
            }

            if ($extension === 'json' && strpos($trimmed, '//') === 0) {
                continue;
            }

            if ($trimmed === '') {
                continue;
            }

            $logical++;
        }

        return $logical;
    }
}
