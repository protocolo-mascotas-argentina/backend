<?php

namespace App\Console\Commands;

use App\Mail\CalcoPackageFollowup;
use App\Models\CalcoPackage;
use App\Services\Mail\OutboundMail;
use App\Settings\CalcoSettings;
use Illuminate\Console\Command;

/**
 * Asks each package holder, once, a week after the download window closed,
 * whether they printed the calcos and where they went. Only packages that
 * were downloaded and not revoked, from accounts that aren't blocked, and
 * not older than LOOKBACK_DAYS so a first run doesn't mail the archive.
 */
class SendCalcoPackageFollowups extends Command
{
    public const int DAYS_AFTER_EXPIRY = 7;

    public const int LOOKBACK_DAYS = 60;

    /**
     * @var string
     */
    protected $signature = 'app:send-calco-package-followups {--dry-run : List the packages that would be asked about}';

    /**
     * @var string
     */
    protected $description = 'Ask calco package holders whether they printed and where the calcos went';

    public function handle(CalcoSettings $settings): int
    {
        $due = now()->subDays($settings->packageDays + self::DAYS_AFTER_EXPIRY);
        $sent = 0;

        CalcoPackage::query()
            ->whereNull('followup_sent_at')
            ->whereNull('revoked_at')
            ->whereNotNull('user_id')
            ->where('created_at', '<=', $due)
            ->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->has('hits')
            ->whereDoesntHave('user.calcoAccessBlock')
            ->with('user')
            ->lazyById()
            ->each(function (CalcoPackage $package) use (&$sent): void {
                if ($this->option('dry-run')) {
                    $this->line("{$package->code()} → {$package->user->email}");

                    return;
                }

                OutboundMail::send(new CalcoPackageFollowup($package), $package->user->email);
                $package->forceFill(['followup_sent_at' => now()])->save();
                $sent++;
            });

        if (! $this->option('dry-run')) {
            $this->info("Asked about {$sent} calco packages.");
        }

        return self::SUCCESS;
    }
}
