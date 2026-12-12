<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('community.whatsappGroupUrl', '');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('community.whatsappGroupUrl');
    }
};
