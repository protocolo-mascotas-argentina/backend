<?php

namespace App\Actions\Calcos;

use App\Models\CalcoModel;
use App\Models\CalcoModelVersion;
use App\Models\User;
use App\Services\Calcos\DieCutSvg;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Freezes a PNG as the next version of a calco. The file is stored byte for
 * byte (nothing resizes, recompresses or strips it) and its hash recorded,
 * together with the cut line drawn for the model as it stands. Uploading the
 * same file as the current version again hands that version back instead of
 * creating a copy.
 *
 * Resolution is not checked here: a low-resolution master can be stored for
 * development, it just can't be published.
 */
class StoreCalcoMasterVersion
{
    public function __construct(private DieCutSvg $dieCutSvg) {}

    public function handle(CalcoModel $model, string $sourcePath, ?User $uploader = null): CalcoModelVersion
    {
        $size = is_file($sourcePath) ? @getimagesize($sourcePath) : false;

        if ($size === false || $size[2] !== IMAGETYPE_PNG) {
            throw new InvalidArgumentException('El archivo maestro tiene que ser un PNG.');
        }

        $sha256 = hash_file('sha256', $sourcePath);

        return DB::transaction(function () use ($model, $sourcePath, $uploader, $size, $sha256): CalcoModelVersion {
            $current = $model->versions()->lockForUpdate()->orderByDesc('number')->first();

            if ($current?->sha256 === $sha256) {
                return $current;
            }

            $number = ($current->number ?? 0) + 1;
            $directory = CalcoModelVersion::directoryFor($model, $number);
            $disk = Storage::disk(CalcoModelVersion::DISK);

            $path = "{$directory}/{$model->slug}-v{$number}.png";
            $source = fopen($sourcePath, 'rb');
            $disk->put($path, $source);
            if (is_resource($source)) {
                fclose($source);
            }

            if (hash('sha256', (string) $disk->get($path)) !== $sha256) {
                $disk->deleteDirectory($directory);

                throw new RuntimeException('El archivo guardado no coincide con el original.');
            }

            $dieCutPath = null;
            $dieCutSha256 = null;
            $svg = $this->dieCutSvg->build($model);

            if ($svg !== null) {
                $dieCutPath = "{$directory}/troquel.svg";
                $disk->put($dieCutPath, $svg);
                $dieCutSha256 = hash('sha256', $svg);
            }

            return $model->versions()->create([
                'number' => $number,
                'path' => $path,
                'sha256' => $sha256,
                'width_px' => $size[0],
                'height_px' => $size[1],
                'bytes' => (int) filesize($sourcePath),
                'die_cut_path' => $dieCutPath,
                'die_cut_sha256' => $dieCutSha256,
                'uploaded_by' => $uploader?->getKey(),
            ]);
        });
    }
}
