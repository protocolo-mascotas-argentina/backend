<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('mobile_app.acceptStats', false);
        $this->migrator->add('mobile_app.statsSalt', rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
        $this->migrator->add('mobile_app.statsSaltId', (string) now()->year);
        $this->migrator->add('mobile_app.statsPreviousSaltId', '');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.acceptStats');
        $this->migrator->deleteIfExists('mobile_app.statsSalt');
        $this->migrator->deleteIfExists('mobile_app.statsSaltId');
        $this->migrator->deleteIfExists('mobile_app.statsPreviousSaltId');
    }
};
