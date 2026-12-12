<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SendPendingVerificationEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-pending-verification-emails
        {--except=* : Email or wildcard pattern to skip, repeatable (e.g. --except=foo@bar.com --except=*@example.com)}
        {--since= : Only users registered on or after this date (Y-m-d)}
        {--limit= : Send at most this many emails}
        {--dry-run : List who would get an email without sending anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a fresh verification email to every user still pending email verification';

    /**
     * Every unverified user who can still receive mail gets a freshly signed
     * WelcomeEmail, unless their address matches one of the --except patterns.
     */
    public function handle(): int
    {
        $exceptions = collect($this->option('except'))
            ->map(fn (string $pattern): string => Str::lower(trim($pattern)))
            ->filter()
            ->values()
            ->all();
        $since = $this->option('since') ? Carbon::parse($this->option('since'))->startOfDay() : null;
        $limit = $this->option('limit') !== null ? max(0, (int) $this->option('limit')) : null;
        $dryRun = (bool) $this->option('dry-run');

        $sent = 0;
        $excluded = 0;

        $query = User::query()
            ->whereNull('email_verified_at')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereNull('email_bounced_at')
            ->whereNull('banned_at')
            ->whereNull('anonymized_at')
            ->when($since, fn ($query) => $query->where('created_at', '>=', $since));

        $query->chunkById(200, function ($users) use ($exceptions, $limit, $dryRun, &$sent, &$excluded): bool {
            foreach ($users as $user) {
                if ($limit !== null && $sent >= $limit) {
                    return false;
                }

                if ($this->isExcluded($user->email, $exceptions)) {
                    $excluded++;

                    continue;
                }

                $this->line(($dryRun ? '[dry-run] ' : '')."Sending to {$user->email} (user {$user->id})");

                if (! $dryRun) {
                    $user->sendEmailVerificationNotification();
                }

                $sent++;
            }

            return true;
        });

        $this->newLine();
        $this->info(($dryRun ? 'Would send' : 'Sent').' '.$sent.' verification email(s).');
        $this->info("Excluded {$excluded} by --except.");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $exceptions
     */
    protected function isExcluded(string $email, array $exceptions): bool
    {
        return $exceptions !== [] && Str::is($exceptions, Str::lower($email));
    }
}
