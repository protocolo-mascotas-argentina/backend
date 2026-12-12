<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pruning.enabled', false);
        $this->migrator->add('pruning.seenAfterDays', 90);
        $this->migrator->add('pruning.dailyLimit', 200);
    }

    public function down(): void
    {
        foreach (['enabled', 'seenAfterDays', 'dailyLimit'] as $key) {
            $this->migrator->deleteIfExists("pruning.{$key}");
        }
    }
};
