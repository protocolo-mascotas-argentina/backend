<?php

namespace App\Console\Commands\Background;

use App\Models\ReunitedPet;
use App\Services\Credential\CredentialInviteSender;
use Illuminate\Console\Command;

/**
 * Every family that was ever reunited here predates the IDM, and the rolling
 * invitation only looks at the last few days. This one walks that backlog from
 * the oldest reunion forward, a small batch per run, so the send stays gradual
 * and any bad news arrives while the batch is still small.
 *
 * Progress is the reunion's own credential_invited_at: rerunning never repeats
 * a family, it advances to the next ones.
 */
class BackfillCredentialInvites extends Command
{
    protected $signature = 'app:backfill-credential-invites
                            {--limit=20 : Cuántas invitaciones enviar en esta corrida}
                            {--dry-run : Muestra a quiénes les tocaría sin enviar ni marcar}';

    protected $description = 'Work through the backlog of past reunions, inviting the oldest ones first';

    public function __construct(private CredentialInviteSender $invites)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');

        $sent = 0;
        $skipped = 0;

        /** @var array<string, true> $addressed */
        $addressed = [];

        $reunions = ReunitedPet::query()
            ->with(['lost.petable', 'lost.contact', 'found.petable', 'found.contact'])
            ->whereNull('credential_invited_at')
            ->lazyById(100);

        foreach ($reunions as $reunion) {
            if ($sent >= $limit) {
                break;
            }

            $recipient = $this->invites->recipientFor($reunion);

            if ($recipient === null) {
                if (! $dryRun) {
                    $this->invites->markInvited($reunion);
                }

                $skipped++;

                continue;
            }

            /*
             * A rescuer can be behind dozens of reunions. One mail per address
             * per run keeps a single inbox from taking the whole batch; the
             * rest stay unmarked and go out on the following runs.
             */
            if (isset($addressed[$recipient])) {
                continue;
            }

            $addressed[$recipient] = true;

            if ($dryRun) {
                $this->line("[simulación] {$reunion->pet_name} → {$recipient}");
                $sent++;

                continue;
            }

            $this->invites->send($reunion);
            $sent++;

            $this->line("Invitación de IDM enviada para {$reunion->pet_name} → {$recipient}");
        }

        $this->info($dryRun
            ? "Invitaciones que se enviarían: {$sent}. Reencuentros sin invitación posible: {$skipped}."
            : "Invitaciones de IDM enviadas: {$sent}. Reencuentros descartados: {$skipped}.");

        return self::SUCCESS;
    }
}
