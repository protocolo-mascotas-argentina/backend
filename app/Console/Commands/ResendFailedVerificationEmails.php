<?php

namespace App\Console\Commands;

use App\Jobs\SendThrottledMailJob;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Carbon;
use Throwable;

class ResendFailedVerificationEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:resend-failed-verification-emails
        {--since= : Only failed jobs that failed on or after this date (Y-m-d)}
        {--dry-run : List who would get a new email without sending or forgetting anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a fresh verification email to unverified users whose welcome email ended in failed_jobs';

    /**
     * The stored links expired long ago, so the failed payload only tells us
     * who never got one: each still-unverified user gets a freshly signed
     * WelcomeEmail and the failed row is forgotten so a rerun never doubles up.
     */
    public function handle(FailedJobProviderInterface $failer): int
    {
        $since = $this->option('since') ? Carbon::parse($this->option('since'))->startOfDay() : null;
        $dryRun = (bool) $this->option('dry-run');

        $resent = [];
        $skipped = 0;
        $unreadable = 0;

        foreach ($failer->all() as $failedJob) {
            if ($since && Carbon::parse($failedJob->failed_at)->lt($since)) {
                continue;
            }

            $payload = json_decode($failedJob->payload, true);

            if (($payload['displayName'] ?? null) !== SendThrottledMailJob::class) {
                continue;
            }

            $command = $payload['data']['command'] ?? '';

            if (! str_contains($command, WelcomeEmail::class)) {
                continue;
            }

            try {
                $job = unserialize($command);
                $user = $job->mailable->user;
            } catch (Throwable $e) {
                if ($e instanceof ModelNotFoundException) {
                    $skipped++;
                    $this->forget($failer, $failedJob->id, $dryRun);

                    continue;
                }

                $unreadable++;
                $this->warn("Could not read failed job {$failedJob->id}: {$e->getMessage()}");

                continue;
            }

            if (isset($resent[$user->id]) || ! $this->shouldResendTo($user)) {
                $skipped += isset($resent[$user->id]) ? 0 : 1;
                $this->forget($failer, $failedJob->id, $dryRun);

                continue;
            }

            $this->line(($dryRun ? '[dry-run] ' : '')."Resending to {$user->email} (user {$user->id})");

            if (! $dryRun) {
                $user->sendEmailVerificationNotification();
            }

            $resent[$user->id] = true;
            $this->forget($failer, $failedJob->id, $dryRun);
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would resend' : 'Resent').' '.count($resent).' verification email(s).');
        $this->info("Skipped {$skipped} (already verified, bounced, banned, anonymized or deleted).");

        if ($unreadable > 0) {
            $this->warn("{$unreadable} failed job(s) could not be read and were left in place.");
        }

        return self::SUCCESS;
    }

    protected function shouldResendTo(User $user): bool
    {
        return ! $user->hasVerifiedEmail()
            && $user->email
            && $user->email_bounced_at === null
            && $user->banned_at === null
            && $user->anonymized_at === null;
    }

    protected function forget(FailedJobProviderInterface $failer, int|string $id, bool $dryRun): void
    {
        if (! $dryRun) {
            $failer->forget($id);
        }
    }
}
