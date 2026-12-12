<?php

namespace Tests;

use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\CalcoModelVersion;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Calco models with real PNG masters on a faked private disk. Call
 * setUpCalcos() from setUp() and tearDownCalcos() from tearDown().
 */
trait BuildsCalcoFixtures
{
    /** @var array<int, string> */
    private array $calcoTemporaryFiles = [];

    protected function setUpCalcos(): void
    {
        Storage::fake(CalcoModelVersion::DISK);
    }

    protected function tearDownCalcos(): void
    {
        foreach ($this->calcoTemporaryFiles as $file) {
            @unlink($file);
        }
    }

    /**
     * A published model whose master passes the resolution check.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function printableModel(array $attributes = []): CalcoModel
    {
        $model = CalcoModel::factory()->create($attributes);
        app(StoreCalcoMasterVersion::class)->handle($model, $this->calcoPng(1563, 1563));
        $model->load('currentVersion')->publish();

        return $model;
    }

    /**
     * An account whose access to these models was approved and is in date.
     *
     * @param  array<int, CalcoModel>  $models
     * @param  array<string, mixed>  $attributes
     */
    protected function approvedUser(array $models, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        CalcoAccessRequest::factory()->approved()->forModels($models)->create(['user_id' => $user->id, 'city' => 'Mar del Plata']);

        return $user;
    }

    protected function calcoPng(int $width, int $height, int $color = 0x555555): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'calco');
        $this->calcoTemporaryFiles[] = $path;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, $color);
        imagepng($image, $path);

        return $path;
    }
}
