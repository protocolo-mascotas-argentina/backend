<?php

namespace App\Console\Commands\Background;

use App\Models\PetCredential;
use App\Utils\Enums\CredentialStatus;
use Illuminate\Console\Command;

/**
 * Moves issued IDMs through their lifecycle: vigente → vencida en gracia →
 * vencida. Nothing is deleted at any point; an expired card only stops showing
 * its data until it is renewed.
 */
class CheckCredentialsExpiry extends Command
{
    protected $signature = 'app:check-credentials-expiry';

    protected $description = 'Flag IDM credentials that entered their grace window or expired for good';

    public function handle(): int
    {
        $graceCount = PetCredential::query()
            ->whereNotNull('expires_at')
            ->where('status', CredentialStatus::Active->value)
            ->where('expires_at', '<', now())
            ->where('expires_at', '>=', now()->subDays(PetCredential::GRACE_DAYS))
            ->update(['status' => CredentialStatus::Grace->value]);

        $expiredCount = PetCredential::query()
            ->whereNotNull('expires_at')
            ->whereIn('status', [CredentialStatus::Active->value, CredentialStatus::Grace->value])
            ->where('expires_at', '<', now()->subDays(PetCredential::GRACE_DAYS))
            ->update(['status' => CredentialStatus::Expired->value]);

        $this->info("IDM en gracia: {$graceCount}. IDM vencidos: {$expiredCount}.");

        return self::SUCCESS;
    }
}
