<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contribution.basePostPrice', 3000);
        $this->migrator->add('contribution.basePostDays', 15);
        $this->migrator->add('contribution.maxExtraAmount', 100000);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('contribution.basePostPrice');
        $this->migrator->deleteIfExists('contribution.basePostDays');
        $this->migrator->deleteIfExists('contribution.maxExtraAmount');
    }
};
