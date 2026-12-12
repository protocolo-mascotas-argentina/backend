<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * App sightings wait for a moderator; on at deploy, approved by themselves after 48 hours.
     */
    public function up(): void
    {
        $this->migrator->add('mobile_app.reviewSightings', true);
        $this->migrator->add('mobile_app.sightingReviewHours', 48);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.reviewSightings');
        $this->migrator->deleteIfExists('mobile_app.sightingReviewHours');
    }
};
