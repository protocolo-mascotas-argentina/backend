<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('velitas.networkEnabled', false);
        $this->migrator->add('velitas.networkThreshold', 5);
        $this->migrator->add('velitas.networkBumpHours', 24);
        $this->migrator->add('velitas.networkBurnHours', 168);
        $this->migrator->add('mobile_app.acceptCarries', false);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('velitas.networkEnabled');
        $this->migrator->deleteIfExists('velitas.networkThreshold');
        $this->migrator->deleteIfExists('velitas.networkBumpHours');
        $this->migrator->deleteIfExists('velitas.networkBurnHours');
        $this->migrator->deleteIfExists('mobile_app.acceptCarries');
    }
};
