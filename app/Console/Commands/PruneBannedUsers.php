<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletion\PruneBannedUser;
use Illuminate\Console\Command;
use Throwable;

class PruneBannedUsers extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:prune-banned-users
        {--user=* : Only these user ids, repeatable}
        {--dry-run : List what would be deleted without touching anything}';

    /**
     * @var string
     */
    protected $description = 'Put every banned account on the ban list and delete it for good';

    /**
     * Clears the backlog of accounts banned before the ban list existed. Each
     * one is listed first, then deleted the same way the admin button does.
     */
    public function handle(PruneBannedUser $pruneBannedUser): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $ids = array_map('intval', (array) $this->option('user'));

        $users = User::query()
            ->whereNotNull('banned_at')
            ->whereNull('anonymized_at')
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'root'))
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        if ($users->isEmpty()) {
            $this->info('No banned accounts to prune.');

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($users as $user) {
            $preview = $pruneBannedUser->preview($user);
            $line = "#{$user->id} {$user->email} · {$preview['posts']} posts · {$preview['messages']} messages";

            if ($dryRun) {
                $this->line("[dry-run] {$line}");

                continue;
            }

            try {
                $summary = $pruneBannedUser->execute($user);
                $this->line("{$line} · {$summary['outcome']}");
            } catch (Throwable $e) {
                $failed++;
                $this->error("#{$user->id} failed: {$e->getMessage()}");
            }
        }

        $this->info(($dryRun ? 'Would prune ' : 'Pruned ').($users->count() - $failed).' account(s).');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
