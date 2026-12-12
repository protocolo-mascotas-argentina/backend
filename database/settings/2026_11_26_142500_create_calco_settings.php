<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('calcos.approvalDays', 90);
        $this->migrator->add('calcos.packageDays', 7);
        $this->migrator->add('calcos.monthlyPackages', 3);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('calcos.approvalDays');
        $this->migrator->deleteIfExists('calcos.packageDays');
        $this->migrator->deleteIfExists('calcos.monthlyPackages');
    }
};
