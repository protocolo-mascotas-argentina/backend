<?php

namespace App\Console\Commands;

use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Models\CalcoModel;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Loads a calco master PNG from disk as the model's next version, the way to
 * bring artwork in before (or instead of) the admin upload. With --publish it
 * also puts the model on the public page, as long as the master passes the
 * resolution check.
 */
class ImportCalcoMaster extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:import-calco-master
        {path : PNG file to import, stored byte for byte}
        {--model= : Slug of the calco model}
        {--publish : Publish the model once the master is in}';

    /**
     * @var string
     */
    protected $description = 'Store a PNG as the next master version of a calco model';

    public function handle(StoreCalcoMasterVersion $storeVersion): int
    {
        $model = CalcoModel::query()->where('slug', (string) $this->option('model'))->first();

        if ($model === null) {
            $this->error('No calco model with slug "'.$this->option('model').'". Known: '.CalcoModel::query()->pluck('slug')->implode(', '));

            return self::FAILURE;
        }

        try {
            $version = $storeVersion->handle($model, (string) $this->argument('path'));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(sprintf(
            '%s %s: %d × %d px, %d dpi efectivos, sha256 %s',
            $version->wasRecentlyCreated ? 'Stored' : 'Already current,',
            $version->label(),
            $version->width_px,
            $version->height_px,
            $model->effectiveDpi($version->width_px, $version->height_px),
            $version->sha256,
        ));

        $model->unsetRelation('currentVersion');
        $issue = $model->printabilityIssue();

        if ($issue !== null) {
            $this->warn('Not printable yet: '.$issue);
        }

        if (! $this->option('publish')) {
            return self::SUCCESS;
        }

        try {
            $model->publish();
        } catch (DomainException $exception) {
            $this->error('Not published: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Published {$model->name}.");

        return self::SUCCESS;
    }
}
