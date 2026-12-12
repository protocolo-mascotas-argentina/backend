<?php

namespace App\Console\Commands;

use App\Ads\Models\Click;
use App\Enums\WebSightingStatus;
use App\Models\ExternalPost;
use App\Models\FormSubmission;
use App\Models\PageHit;
use App\Models\PetCredentialReveal;
use App\Models\WebSighting;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Enforces the retention periods the privacy policy promises.
 *
 * A retention clause with no job behind it is a clause nobody can defend, so
 * every period stated in the policy is a branch of this command. The periods
 * live here rather than in config because they are a published commitment: a
 * change to one is a change to the document.
 */
class PruneTrackingData extends Command
{
    protected $signature = 'app:prune-tracking-data {--dry-run : Count what would be pruned without touching anything}';

    protected $description = 'Delete the technical traces whose retention period has run out';

    private const PAGE_HITS_MONTHS = 12;

    private const CLICKS_MONTHS = 12;

    private const SUBMISSION_TRACKING_MONTHS = 24;

    /**
     * Reveals outlive the credential itself: an owner may still need to reach
     * the person who scanned the tag long after the card lapsed.
     */
    private const REVEALS_MONTHS_AFTER_EXPIRY = 12;

    private const UNMATCHED_SCRAPE_DAYS = 90;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $rows = [
            ['page_hits', $this->pruneModel(PageHit::class, now()->subMonths(self::PAGE_HITS_MONTHS), $dryRun)],
            ['clicks', $this->pruneModel(Click::class, now()->subMonths(self::CLICKS_MONTHS), $dryRun)],
            ['form_submissions (ip/ua)', $this->forgetSubmissionTracking($dryRun)],
            ['pet_credential_reveals', $this->pruneReveals($dryRun)],
            ['web_sightings sin match', $this->pruneWebSightings($dryRun)],
            ['external_posts sin caso', $this->pruneExternalPosts($dryRun)],
        ];

        $this->table(['Registro', $dryRun ? 'A purgar' : 'Purgados'], $rows);

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function pruneModel(string $model, Carbon $before, bool $dryRun): int
    {
        $query = $model::query()->where('created_at', '<', $before);

        if ($dryRun) {
            return $query->count();
        }

        return $query->delete();
    }

    /**
     * The submission itself is the source of truth for reprocessing and stays.
     * Only the IP and the user agent, which identify a person rather than a
     * case, are forgotten.
     */
    private function forgetSubmissionTracking(bool $dryRun): int
    {
        $query = FormSubmission::query()
            ->where('created_at', '<', now()->subMonths(self::SUBMISSION_TRACKING_MONTHS))
            ->where(function ($query): void {
                $query->whereNotNull('ip_address')->orWhereNotNull('user_agent');
            });

        if ($dryRun) {
            return $query->count();
        }

        return $query->update(['ip_address' => null, 'user_agent' => null]);
    }

    private function pruneReveals(bool $dryRun): int
    {
        $cutoff = now()->subMonths(self::REVEALS_MONTHS_AFTER_EXPIRY);

        $query = PetCredentialReveal::query()
            ->whereHas('petCredential', fn ($query) => $query->whereNotNull('expires_at')->where('expires_at', '<', $cutoff));

        if ($dryRun) {
            return $query->count();
        }

        return $query->delete();
    }

    private function pruneWebSightings(bool $dryRun): int
    {
        $query = WebSighting::query()
            ->where('created_at', '<', now()->subDays(self::UNMATCHED_SCRAPE_DAYS))
            ->whereIn('status', [WebSightingStatus::Pending, WebSightingStatus::Rejected]);

        if ($dryRun) {
            return $query->count();
        }

        return $query->delete();
    }

    private function pruneExternalPosts(bool $dryRun): int
    {
        $query = ExternalPost::query()
            ->withTrashed()
            ->where('created_at', '<', now()->subDays(self::UNMATCHED_SCRAPE_DAYS))
            ->whereNull('pet_id')
            ->whereIn('status', [ExternalPostStatus::Skipped, ExternalPostStatus::Failed, ExternalPostStatus::Pending]);

        if ($dryRun) {
            return $query->count();
        }

        return $query->forceDelete();
    }
}
