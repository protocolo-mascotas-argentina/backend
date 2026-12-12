<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pet_features.enabled', false);
        $this->migrator->add('pet_features.minConfidence', 7);
        $this->migrator->add('pet_features.maxFeatures', 8);
        $this->migrator->add('pet_features.maxPhotos', 4);
        $this->migrator->add('pet_features.candidateCap', 3000);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('pet_features.enabled');
        $this->migrator->deleteIfExists('pet_features.minConfidence');
        $this->migrator->deleteIfExists('pet_features.maxFeatures');
        $this->migrator->deleteIfExists('pet_features.maxPhotos');
        $this->migrator->deleteIfExists('pet_features.candidateCap');
    }
};
