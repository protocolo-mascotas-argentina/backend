<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The site may carry the phone app's knocks between phones; off at deploy.
     */
    public function up(): void
    {
        $this->migrator->add('mobile_app.relayKnocks', false);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('mobile_app.relayKnocks');
    }
};
