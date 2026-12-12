<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('instagram_schedule.autoQueueFound', false);
        $this->migrator->add('instagram_schedule.autoQueueLost', false);
        $this->migrator->add('instagram_schedule.foundDelayMinutes', 30);
        $this->migrator->add('instagram_schedule.foundDailyCap', 5);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('instagram_schedule.autoQueueFound');
        $this->migrator->deleteIfExists('instagram_schedule.autoQueueLost');
        $this->migrator->deleteIfExists('instagram_schedule.foundDelayMinutes');
        $this->migrator->deleteIfExists('instagram_schedule.foundDailyCap');
    }
};
