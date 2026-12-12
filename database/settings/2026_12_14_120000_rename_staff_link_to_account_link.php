<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Every account can link the app now, not only staff: same switch, new name.
     */
    public function up(): void
    {
        $this->migrator->rename('mobile_app.staffLink', 'mobile_app.accountLink');
    }

    public function down(): void
    {
        $this->migrator->rename('mobile_app.accountLink', 'mobile_app.staffLink');
    }
};
