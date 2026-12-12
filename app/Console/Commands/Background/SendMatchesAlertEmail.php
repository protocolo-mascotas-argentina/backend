<?php

namespace App\Console\Commands\Background;

use App\Mail\MatchesAlert;
use App\Models\PetComparison;
use App\Services\Mail\OutboundMail;
use App\Settings\MatchingSettings;
use Illuminate\Console\Command;

class SendMatchesAlertEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-matches-alert-email {--skip-emails=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send matches alert email';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $skipEmailsOption = $this->option('skip-emails');
        $skipEmails = $skipEmailsOption ? array_map('strtolower', array_map('trim', explode(',', $skipEmailsOption))) : [];

        $petComparisons = PetComparison::with(['lostPet.petable', 'foundPet.petable'])
            ->where('score', '>=', app(MatchingSettings::class)->comparisonThreshold - 30)
            ->where('votes_balance', '>=', 1)
            ->orderBy('score', 'desc')
            ->orderBy('distance', 'asc')
            ->orderBy('votes_balance', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        $emailedRecipients = [];

        foreach ($petComparisons as $petComparison) {

            $lostPetPost = $petComparison->lostPet;
            $foundPetPost = $petComparison->foundPet;

            $contactLost = $lostPetPost->contact;
            $contactFound = $foundPetPost->contact;

            $userLost = $lostPetPost->user;
            $userFound = $foundPetPost->user;

            $lostPet = $lostPetPost->petable;
            $foundPet = $foundPetPost->petable;

            $toEmailLost = strtolower($userLost->email ?? $contactLost->email);
            $toEmailFound = strtolower($userFound->email ?? $contactFound->email);

            if (! empty($toEmailLost) && ! in_array($toEmailLost, $emailedRecipients) && ! in_array($toEmailLost, $skipEmails)) {
                activity()
                    ->performedOn($contactLost)
                    ->withProperties(['type' => 'info'])
                    ->log('se envió mail de alerta de coincidencias');

                logger()->info("Sending Match Alert email LOST_PET_ID='{$lostPet->id}'");

                $link = route('pet.matches.show', $petComparison);
                $contactName = $contactLost->name ?? '';

                $this->info("Queueing for <{$toEmailLost}>");
                OutboundMail::send(new MatchesAlert($contactName, $lostPet, $link), $toEmailLost);

                $emailedRecipients[] = $toEmailLost;
            } else {
                logger()->info("No email for LOST_PET_ID={$lostPetPost->id}, email already sent, email is in the skip list, or no email notifications purchased, skipping");
            }

            if (! empty($toEmailFound) && ! in_array($toEmailFound, $emailedRecipients) && ! in_array($toEmailFound, $skipEmails)) {
                activity()
                    ->performedOn($contactFound)
                    ->withProperties(['type' => 'info'])
                    ->log('se envió mail de alerta de coincidencias');

                logger()->info("Sending Match Alert email FOUND_PET_ID='{$foundPet->id}'");

                $link = route('pet.matches.show', $petComparison);
                $contactName = $contactFound->name ?? '';

                $this->info("Queueing for <{$toEmailFound}>");
                OutboundMail::send(new MatchesAlert($contactName, $foundPet, $link), $toEmailFound);

                $emailedRecipients[] = $toEmailFound;
            } else {
                logger()->info("No email for FOUND_PET_ID={$foundPetPost->id}, email already sent, or email is in the skip list, skipping");
            }
        }

        $this->info('Emails queued');
    }
}
