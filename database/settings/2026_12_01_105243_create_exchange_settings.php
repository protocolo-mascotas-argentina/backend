<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('exchange.inboundEnabled', false);
        $this->migrator->add('exchange.backlogAlert', 10);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('exchange.inboundEnabled');
        $this->migrator->deleteIfExists('exchange.backlogAlert');
    }
};
