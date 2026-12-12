<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quick_sighting.liveFollowupV2', false);
        $this->migrator->add('quick_sighting.delayMinutes', 5);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('quick_sighting.liveFollowupV2');
        $this->migrator->deleteIfExists('quick_sighting.delayMinutes');
    }
};
