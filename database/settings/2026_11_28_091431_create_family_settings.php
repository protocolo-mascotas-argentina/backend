<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('family.maxCoManagers', 4);
        $this->migrator->add('family.invitationHours', 72);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('family.maxCoManagers');
        $this->migrator->deleteIfExists('family.invitationHours');
    }
};
