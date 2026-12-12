<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('api_monitor.enabled', true);
        $this->migrator->add('api_monitor.logMeidam', true);
        $this->migrator->add('api_monitor.logPublicApi', true);
        $this->migrator->add('api_monitor.logMcp', true);
        $this->migrator->add('api_monitor.logWebhooks', true);
        $this->migrator->add('api_monitor.retentionDays', 30);
    }

    public function down(): void
    {
        foreach (['enabled', 'logMeidam', 'logPublicApi', 'logMcp', 'logWebhooks', 'retentionDays'] as $key) {
            $this->migrator->deleteIfExists("api_monitor.{$key}");
        }
    }
};
