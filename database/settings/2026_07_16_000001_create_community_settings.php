<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add(
            'community.telegramInviteUrl',
            (string) config('services.telegram-bot-api.community_group_url', '')
        );
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('community.telegramInviteUrl');
    }
};
