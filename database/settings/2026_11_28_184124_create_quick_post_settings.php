<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quick_post.enabled', false);
        $this->migrator->add('quick_post.dailyLimit', 3);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('quick_post.enabled');
        $this->migrator->deleteIfExists('quick_post.dailyLimit');
    }
};
