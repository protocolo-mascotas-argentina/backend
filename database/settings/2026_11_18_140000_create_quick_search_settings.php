<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quick_search.audience', 'staff');
        $this->migrator->add('quick_search.weightAttributes', 40);
        $this->migrator->add('quick_search.weightText', 25);
        $this->migrator->add('quick_search.weightDistance', 20);
        $this->migrator->add('quick_search.weightRecency', 10);
        $this->migrator->add('quick_search.weightPhoto', 25);
    }

    public function down(): void
    {
        foreach (['audience', 'weightAttributes', 'weightText', 'weightDistance', 'weightRecency', 'weightPhoto'] as $key) {
            $this->migrator->deleteIfExists('quick_search.'.$key);
        }
    }
};
