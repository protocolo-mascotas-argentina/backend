<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The guide pivot was reverted: remove its settings rows where they already ran. Irreversible on purpose.
 */
return new class extends SettingsMigration
{
    /**
     * @var list<string>
     */
    private const PROPERTIES = [
        'guide.lostPublished',
        'guide.foundPublished',
        'guide.revision',
        'guide.lostPrice',
        'guide.accessDays',
        'guide.maxSessions',
        'sunset.announceAt',
        'sunset.intakeClosesAt',
        'sunset.purgedAt',
    ];

    public function up(): void
    {
        foreach (self::PROPERTIES as $property) {
            $this->migrator->deleteIfExists($property);
        }
    }

    public function down(): void {}
};
