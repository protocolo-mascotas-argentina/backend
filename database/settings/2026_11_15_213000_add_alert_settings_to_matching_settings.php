<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('matching.urgentSightingHours', 72);
        $this->migrator->add('matching.photoEscalationScore', 0.80);
        $this->migrator->add('matching.sightingPhotoDailyCap', 100);
        $this->migrator->add('matching.comparisonPhotoDailyCap', 50);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('matching.urgentSightingHours');
        $this->migrator->deleteIfExists('matching.photoEscalationScore');
        $this->migrator->deleteIfExists('matching.sightingPhotoDailyCap');
        $this->migrator->deleteIfExists('matching.comparisonPhotoDailyCap');
    }
};
