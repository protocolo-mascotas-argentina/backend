<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Families publish before confirming their e-mail; the post waits
     * UnverifiedPosts::HIDE_AFTER_HOURS for it.
     */
    public function up(): void
    {
        $this->migrator->add('quick_post.publishBeforeVerify', true);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('quick_post.publishBeforeVerify');
    }
};
