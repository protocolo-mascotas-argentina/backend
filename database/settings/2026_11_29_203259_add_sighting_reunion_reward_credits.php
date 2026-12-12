<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ai_credits.sightingReunionRewardCredits', 50);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('ai_credits.sightingReunionRewardCredits');
    }
};
