<?php

namespace App\Console\Commands;

use App\Services\Standards\MeidamPublication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Writes the rendered MEIDAM-AR files (JSON Schema, OpenAPI, Markdown) into the
 * spec repository's dist folder. Run it against a checkout (MEIDAM_PATH) after
 * adding a version or changing a renderer, then commit dist there with it.
 */
class ExportMeidamStandard extends Command
{
    protected $signature = 'app:export-meidam-standard {--path= : Spec repository checkout (defaults to biz.meidam.path)}';

    protected $description = 'Render every MEIDAM-AR version into the spec repository dist folder';

    public function handle(MeidamPublication $publication): int
    {
        $dist = rtrim($this->option('path') ?: config('biz.meidam.path'), '/').'/dist';

        if (str_contains($dist, '/vendor/')) {
            $this->error('Esa ruta es la copia instalada por Composer. Apuntá MEIDAM_PATH (o --path) a un checkout del repositorio.');

            return self::FAILURE;
        }

        File::deleteDirectory($dist);

        foreach ($publication->files() as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$dist}/{$path}"));
            File::put("{$dist}/{$path}", $contents);
            $this->line("dist/{$path}");
        }

        $this->info('Listo. Revisá y commiteá dist en el repositorio del estándar.');

        return self::SUCCESS;
    }
}
