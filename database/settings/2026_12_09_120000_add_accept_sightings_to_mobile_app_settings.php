<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The site takes the seen cases phones send as quick sightings; on at deploy.
     */
    public function up(): void
    {
        $this->migrator->add('mobile_app.acceptSightings', true);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.acceptSightings');
    }
};
