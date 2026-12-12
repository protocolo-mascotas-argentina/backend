<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Phones may report a case for staff to review; on at deploy.
     */
    public function up(): void
    {
        $this->migrator->add('mobile_app.acceptReports', true);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.acceptReports');
    }
};
