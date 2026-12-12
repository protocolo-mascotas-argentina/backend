<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletion\DeleteAccountService;
use Illuminate\Console\Command;

class PruneAbandonedSignups extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:prune-abandoned-signups
        {--days=30 : Delete unconfirmed accounts created this many days ago}
        {--dry-run : List who would be deleted without touching anything}';

    /**
     * @var string
     */
    protected $description = 'Delete accounts that never confirmed their e-mail and own nothing';

    /**
     * A row in any of these keeps the account. Soft-deleted form submissions
     * count too.
     *
     * @var list<string>
     */
    private const array OWNED_TABLES = ['lost_pets', 'found_pets', 'seen_pets', 'form_submissions', 'orders', 'messages', 'comments'];

    /**
     * An account that never confirmed its e-mail and never published is only
     * a row after a while. Anything it owns (a post, a form, an order, a
     * message) keeps it. These are not banned, so nothing goes on the ban list.
     */
    public function handle(DeleteAccountService $deleteAccountService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $days = max(1, (int) $this->option('days'));

        $users = User::query()
            ->whereNull('email_verified_at')
            ->whereNull('anonymized_at')
            ->where('created_at', '<=', now()->subDays($days))
            ->whereDoesntHave('quickSightseeings')
            ->whereDoesntHave('roles')
            ->where(function ($query): void {
                foreach (self::OWNED_TABLES as $table) {
                    $query->whereNotExists(fn ($owned) => $owned->selectRaw(1)->from($table)->whereColumn("{$table}.user_id", 'users.id'));
                }
            })
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            if ($dryRun) {
                $this->line("[dry-run] #{$user->id} {$user->email} · registered {$user->created_at->toDateString()}");

                continue;
            }

            $result = $deleteAccountService->execute($user, 'Cuenta sin confirmar');
            $this->line("#{$user->id} · {$result['outcome']}");
        }

        $this->info(($dryRun ? 'Would delete ' : 'Deleted ').$users->count().' unconfirmed account(s).');

        return self::SUCCESS;
    }
}
