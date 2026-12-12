<?php

namespace App\Console\Commands\Background;

use App\Models\ReunitedPet;
use App\Services\Credential\CredentialInviteSender;
use Illuminate\Console\Command;

/**
 * The reunion itself is never monetised: the thanks page carries an offer, and
 * this mail follows a few days later, once the dust has settled.
 */
class SendCredentialInvites extends Command
{
    protected $signature = 'app:send-credential-invites';

    protected $description = 'Invite recently reunited families to issue an IDM for their pet';

    public function __construct(private CredentialInviteSender $invites)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $delay = (int) config('biz.credential.reunion_invite_delay_days', 3);

        $reunions = ReunitedPet::query()
            ->with(['lost.petable', 'lost.contact', 'found.petable', 'found.contact'])
            ->whereNull('credential_invited_at')
            ->where('created_at', '<=', now()->subDays($delay))
            ->where('created_at', '>=', now()->subDays($delay + 7))
            ->get();

        $sent = 0;

        foreach ($reunions as $reunion) {
            $email = $this->invites->send($reunion);

            if ($email === null) {
                continue;
            }

            $sent++;
            $this->line("Invitación de IDM enviada para {$reunion->pet_name} → {$email}");
        }

        $this->info("Invitaciones de IDM enviadas: {$sent}.");

        return self::SUCCESS;
    }
}
