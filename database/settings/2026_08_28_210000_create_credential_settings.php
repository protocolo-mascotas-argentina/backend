<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('credential.promotionEnabled', false);
        $this->migrator->add('credential.promotionPercent', 50);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('credential.promotionEnabled');
        $this->migrator->deleteIfExists('credential.promotionPercent');
    }
};
