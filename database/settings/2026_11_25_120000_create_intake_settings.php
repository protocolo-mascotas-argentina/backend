<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('intake.enabled', true);
        $this->migrator->add('intake.graceDays', 2);
        $this->migrator->add('intake.snoozeDays', 3);
        $this->migrator->add('intake.maxSnoozes', 2);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('intake.enabled');
        $this->migrator->deleteIfExists('intake.graceDays');
        $this->migrator->deleteIfExists('intake.snoozeDays');
        $this->migrator->deleteIfExists('intake.maxSnoozes');
    }
};
