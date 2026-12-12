<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('matching.rescueSpeciesScore', 0.85);
        $this->migrator->add('matching.rescueStrictScore', 0.75);
        $this->migrator->add('matching.caseReviewForOwners', false);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('matching.rescueSpeciesScore');
        $this->migrator->deleteIfExists('matching.rescueStrictScore');
        $this->migrator->deleteIfExists('matching.caseReviewForOwners');
    }
};
