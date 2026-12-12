<?php

namespace App\Services\Calcos;

use App\Models\CalcoModelVersion;
use App\Models\CalcoPackage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use ZipArchive;

/**
 * Writes the ZIP of a calco package: each master PNG exactly as stored, its
 * cut line, the instructions PDF made out to the holder, a plain-text LEEME
 * and SHA256SUMS listing the hash of every other file. Everything sits under
 * a folder named after the package code.
 */
class CalcoPackageBuilder
{
    public function build(CalcoPackage $package): void
    {
        $package->loadMissing(['user', 'versions.calcoModel']);
        $versionDisk = Storage::disk(CalcoModelVersion::DISK);
        $folder = $package->code();

        /** @var array<string, string> $files */
        $files = [];
        foreach ($package->versions as $version) {
            $base = "{$version->calcoModel->slug}-{$version->label()}";
            $files["{$base}.png"] = (string) $versionDisk->get($version->path);

            if ($version->die_cut_path !== null) {
                $files["{$base}-troquel.svg"] = (string) $versionDisk->get($version->die_cut_path);
            }
        }

        $data = [
            'package' => $package,
            'files' => array_map(fn (string $contents): string => hash('sha256', $contents), $files),
            'verifyUrl' => $package->verifyUrl(),
        ];

        $files['instrucciones-imprenta.pdf'] = Pdf::loadView('calcos.package.instructions', [...$data, 'qr' => $this->qrDataUri($package)])
            ->setPaper('a4')
            ->output();
        $files['LEEME.txt'] = view('calcos.package.readme', $data)->render();
        $files['SHA256SUMS.txt'] = collect($files)
            ->map(fn (string $contents, string $name): string => hash('sha256', $contents).'  '.$name)
            ->implode("\n")."\n";

        $temporary = (string) tempnam(sys_get_temp_dir(), 'calco-package');

        try {
            $zip = new ZipArchive;
            if ($zip->open($temporary, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el ZIP del paquete.');
            }
            foreach ($files as $name => $contents) {
                $zip->addFromString("{$folder}/{$name}", $contents);
            }
            $zip->close();

            $path = CalcoPackage::directoryFor($package->id).'/'.$package->filename();
            Storage::disk(CalcoPackage::DISK)->put($path, (string) file_get_contents($temporary));

            $package->forceFill([
                'path' => $path,
                'sha256' => hash_file('sha256', $temporary),
                'bytes' => (int) filesize($temporary),
            ])->save();
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * dompdf cannot fetch remote files, so the QR travels inside the PDF.
     */
    private function qrDataUri(CalcoPackage $package): string
    {
        $svg = (string) QrCode::format('svg')
            ->size(320)
            ->margin(0)
            ->errorCorrection('M')
            ->generate($package->verifyUrl());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
