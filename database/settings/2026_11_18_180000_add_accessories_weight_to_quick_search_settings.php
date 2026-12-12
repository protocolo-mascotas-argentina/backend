<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quick_search.weightAccessories', 15);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('quick_search.weightAccessories');
    }
};
