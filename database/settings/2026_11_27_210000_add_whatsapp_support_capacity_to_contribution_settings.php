<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contribution.whatsappSupportCapacity', 10);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('contribution.whatsappSupportCapacity');
    }
};
