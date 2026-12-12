<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('instagram_collaborators.dailyCap', 1);
        $this->migrator->add('instagram_collaborators.weeklyCap', 4);
        $this->migrator->add('instagram_collaborators.pauseAfterUnaccepted', 5);
        $this->migrator->add('instagram_collaborators.pauseAfterRejected', 2);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('instagram_collaborators.dailyCap');
        $this->migrator->deleteIfExists('instagram_collaborators.weeklyCap');
        $this->migrator->deleteIfExists('instagram_collaborators.pauseAfterUnaccepted');
        $this->migrator->deleteIfExists('instagram_collaborators.pauseAfterRejected');
    }
};
