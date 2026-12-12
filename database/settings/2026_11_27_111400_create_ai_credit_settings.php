<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ai_credits.enforced', false);
        $this->migrator->add('ai_credits.consentVersion', '2026-11');
        $this->migrator->add('ai_credits.pricePosterRefine', 1);
        $this->migrator->add('ai_credits.pricePosterImage', 5);
        $this->migrator->add('ai_credits.pricePhotoLookup', 3);
        $this->migrator->add('ai_credits.priceQuickSearch', 1);
        $this->migrator->add('ai_credits.priceQuickSearchPhoto', 2);
        $this->migrator->add('ai_credits.priceWebSearchScan', 2);
        $this->migrator->add('ai_credits.grantExpiryMonths', 6);
        $this->migrator->add('ai_credits.sightingRewardCredits', 5);
        $this->migrator->add('ai_credits.contributionGrantCredits', 10);
        $this->migrator->add('ai_credits.packs', [
            ['key' => 'pack-10', 'credits' => 10, 'price' => 0, 'active' => false],
            ['key' => 'pack-30', 'credits' => 30, 'price' => 0, 'active' => false],
            ['key' => 'pack-100', 'credits' => 100, 'price' => 0, 'active' => false],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'enforced', 'consentVersion', 'pricePosterRefine', 'pricePosterImage', 'pricePhotoLookup',
            'priceQuickSearch', 'priceQuickSearchPhoto', 'priceWebSearchScan', 'grantExpiryMonths',
            'sightingRewardCredits', 'contributionGrantCredits', 'packs',
        ] as $key) {
            $this->migrator->deleteIfExists('ai_credits.'.$key);
        }
    }
};
