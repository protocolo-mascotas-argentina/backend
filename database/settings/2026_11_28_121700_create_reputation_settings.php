<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('reputation.bronzeScore', 5);
        $this->migrator->add('reputation.silverScore', 25);
        $this->migrator->add('reputation.restrictedScore', -15);
        $this->migrator->add('reputation.silverMinAccountDays', 60);
        $this->migrator->add('reputation.positiveMonths', 24);
        $this->migrator->add('reputation.negativeMonths', 12);
        $this->migrator->add('reputation.communityActiveMonths', 6);
        $this->migrator->add('reputation.blockedByThreshold', 3);
        $this->migrator->add('reputation.blockedByDays', 90);
        $this->migrator->add('reputation.weights', []);
    }

    public function down(): void
    {
        foreach (['bronzeScore', 'silverScore', 'restrictedScore', 'silverMinAccountDays', 'positiveMonths', 'negativeMonths', 'communityActiveMonths', 'blockedByThreshold', 'blockedByDays', 'weights'] as $key) {
            $this->migrator->deleteIfExists("reputation.{$key}");
        }
    }
};
