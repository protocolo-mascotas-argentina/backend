<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('newsletter.enabled', false);
        $this->migrator->add('newsletter.familyGroupId', null);
        $this->migrator->add('newsletter.transitGroupId', null);
        $this->migrator->add('newsletter.moderatorGroupId', null);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('newsletter.enabled');
        $this->migrator->deleteIfExists('newsletter.familyGroupId');
        $this->migrator->deleteIfExists('newsletter.transitGroupId');
        $this->migrator->deleteIfExists('newsletter.moderatorGroupId');
    }
};
