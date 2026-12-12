<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('instagram_schedule.enabled', false);
        $this->migrator->add('instagram_schedule.paused', false);
        $this->migrator->add('instagram_schedule.pauseReason', null);
        $this->migrator->add('instagram_schedule.slots', ['10:00', '14:00', '19:00']);
        $this->migrator->add('instagram_schedule.dailyCap', 3);
        $this->migrator->add('instagram_schedule.minGapMinutes', 30);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('instagram_schedule.enabled');
        $this->migrator->deleteIfExists('instagram_schedule.paused');
        $this->migrator->deleteIfExists('instagram_schedule.pauseReason');
        $this->migrator->deleteIfExists('instagram_schedule.slots');
        $this->migrator->deleteIfExists('instagram_schedule.dailyCap');
        $this->migrator->deleteIfExists('instagram_schedule.minGapMinutes');
    }
};
