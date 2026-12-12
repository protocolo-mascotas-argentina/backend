<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('matching.comparisonThreshold', (int) config('biz.comparison-treshold', 600));
        $this->migrator->add('matching.matchThreshold', (int) config('biz.match-treshold', 80));
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('matching.comparisonThreshold');
        $this->migrator->deleteIfExists('matching.matchThreshold');
    }
};
