<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('push.enabled', false);
        $this->migrator->add('push.hourlyCap', 6);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('push.enabled');
        $this->migrator->deleteIfExists('push.hourlyCap');
    }
};
