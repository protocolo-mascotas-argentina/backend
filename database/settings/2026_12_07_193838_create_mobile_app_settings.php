<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The phone app may send cases to the site; off at deploy.
     */
    public function up(): void
    {
        $this->migrator->add('mobile_app.acceptSubmissions', false);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.acceptSubmissions');
    }
};
