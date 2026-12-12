<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Checkout, contributions and AI credits were removed: drop their settings rows. Irreversible on purpose.
 */
return new class extends SettingsMigration
{
    /**
     * @var list<string>
     */
    private const PROPERTIES = [
        'ai_credits.consentVersion',
        'ai_credits.contributionGrantCredits',
        'ai_credits.enforced',
        'ai_credits.grantExpiryMonths',
        'ai_credits.packs',
        'ai_credits.pricePhotoLookup',
        'ai_credits.pricePosterImage',
        'ai_credits.pricePosterRefine',
        'ai_credits.priceQuickSearch',
        'ai_credits.priceQuickSearchPhoto',
        'ai_credits.priceWebSearchScan',
        'ai_credits.sightingReunionRewardCredits',
        'ai_credits.sightingRewardCredits',
        'contribution.basePostDays',
        'contribution.basePostPrice',
        'contribution.maxExtraAmount',
        'contribution.whatsappSupportCapacity',
        'credential.promotionEnabled',
        'credential.promotionPercent',
    ];

    public function up(): void
    {
        foreach (self::PROPERTIES as $property) {
            $this->migrator->deleteIfExists($property);
        }
    }

    public function down(): void {}
};
