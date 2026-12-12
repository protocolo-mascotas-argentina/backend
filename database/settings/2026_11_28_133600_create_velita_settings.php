<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('velitas.enabled', false);
        $this->migrator->add('velitas.burnHours', 48);
        $this->migrator->add('velitas.cooldownHours', 24);
        $this->migrator->add('velitas.bumpHours', 24);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('velitas.enabled');
        $this->migrator->deleteIfExists('velitas.burnHours');
        $this->migrator->deleteIfExists('velitas.cooldownHours');
        $this->migrator->deleteIfExists('velitas.bumpHours');
    }
};
