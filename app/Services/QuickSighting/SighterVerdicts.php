<?php

namespace App\Services\QuickSighting;

use App\Enums\NotificationType;
use App\Enums\QuickSightingFunnelStep;
use App\Enums\SighterAnswer;
use App\Enums\SighterStillThere;
use App\Mail\SighterSaysThisIsIt;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Notifications\SighterSaysThisIsItTelegram;
use App\Services\Comparison\SightingAlertMailer;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\UserNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * The sighter's "¡es este!" / "no es" on the lost look-alikes of the animal
 * they saw. A "¡es este!" alerts the lost family (bell to everyone running the
 * post, email to the holder under the essentials grant, never with contact
 * details) and the team, once per pair. With consent it also opens the
 * sighter's contact to that family through the contact unlock gate.
 *
 * One animal rarely matches more than {@see MAX_PER_SIGHTING} lost pets and
 * nobody honestly sees {@see MAX_PER_DAY} a day: past either, the answer is
 * kept for the team but nobody is alerted.
 */
class SighterVerdicts
{
    public const int MAX_PER_SIGHTING = 2;

    public const int MAX_PER_DAY = 5;

    public function __construct(
        private UserNotifier $notifier,
        private SightingAlertMailer $sightingMailer,
        private SightingFunnel $funnel,
    ) {}

    /**
     * The pair belongs to this sighting and the account is the one that reported it.
     */
    public function canAnswer(User $user, QuickSightseeing $quickSightseeing, PetSightseeing $pair): bool
    {
        return $quickSightseeing->user_id === $user->id
            && ! $user->isBanned()
            && $quickSightseeing->linked_post_type === SeenPet::class
            && $quickSightseeing->linked_post_id === $pair->seen_pet_id;
    }

    public function record(
        User $user,
        QuickSightseeing $quickSightseeing,
        PetSightseeing $pair,
        SighterAnswer $answer,
        bool $sharesContact = false,
        ?string $phone = null,
        ?SighterStillThere $stillThere = null,
        ?bool $canHold = null,
    ): SighterVerdict {
        $verdict = DB::transaction(function () use ($user, $quickSightseeing, $pair, $answer, $sharesContact, $phone, $stillThere, $canHold): SighterVerdict {
            $verdict = SighterVerdict::query()->lockForUpdate()->firstOrNew([
                'pet_sightseeing_id' => $pair->id,
                'user_id' => $user->id,
            ]);

            $becomesYes = $answer === SighterAnswer::ThisIsIt && ! ($verdict->exists && $verdict->isThisIsIt());

            $verdict->fill([
                'quick_sightseeing_id' => $quickSightseeing->id,
                'answer' => $answer,
                'shares_contact' => $answer === SighterAnswer::ThisIsIt && $sharesContact,
                'still_there' => $answer === SighterAnswer::ThisIsIt ? $stillThere : null,
                'can_hold' => $answer === SighterAnswer::ThisIsIt ? $canHold : null,
            ]);

            if ($becomesYes && $verdict->alerted_at === null && $this->overCap($user, $quickSightseeing, $pair)) {
                $verdict->capped_at = now();
            }

            $verdict->save();

            if ($verdict->shares_contact) {
                $this->shareContact($user, $pair, $phone);
            }

            return $verdict;
        });

        activity()
            ->causedBy($user)
            ->performedOn($pair)
            ->withProperties([
                'type' => 'info',
                'answer' => $answer->value,
                'shares_contact' => $verdict->shares_contact,
                'still_there' => $verdict->still_there?->value,
                'can_hold' => $verdict->can_hold,
                'capped' => $verdict->capped_at !== null,
            ])
            ->log($answer === SighterAnswer::ThisIsIt ? 'dijo que es la mascota que vio' : 'dijo que no es la mascota que vio');

        $this->funnel->record($quickSightseeing, QuickSightingFunnelStep::MatchAnswered);

        if ($verdict->isThisIsIt()) {
            $this->funnel->record($quickSightseeing, QuickSightingFunnelStep::ThisIsIt);
            $this->alert($verdict, $pair);
        }

        return $verdict;
    }

    private function overCap(User $user, QuickSightseeing $quickSightseeing, PetSightseeing $pair): bool
    {
        $yes = SighterVerdict::query()
            ->where('user_id', $user->id)
            ->where('answer', SighterAnswer::ThisIsIt)
            ->where('pet_sightseeing_id', '!=', $pair->id);

        return (clone $yes)->where('quick_sightseeing_id', $quickSightseeing->id)->count() >= self::MAX_PER_SIGHTING
            || (clone $yes)->where('created_at', '>=', now()->startOfDay())->count() >= self::MAX_PER_DAY;
    }

    /**
     * Keeps the phone on the account and makes sure the sighting's contact
     * carries it, so the family can actually call.
     */
    private function shareContact(User $user, PetSightseeing $pair, ?string $phone): void
    {
        if (filled($phone) && $phone !== $user->phone) {
            $user->forceFill(['phone' => $phone])->save();
        }

        $contact = $pair->seenPet?->contact;

        if ($contact !== null && blank($contact->mobile) && filled($user->phone)) {
            $contact->forceFill(['mobile' => $user->phone])->save();
        }
    }

    private function alert(SighterVerdict $verdict, PetSightseeing $pair): void
    {
        if ($verdict->capped_at !== null) {
            return;
        }

        $claimed = SighterVerdict::query()
            ->whereKey($verdict->getKey())
            ->whereNull('alerted_at')
            ->update(['alerted_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $verdict->refresh();
        $lostPet = $pair->lostPet;

        if ($lostPet === null) {
            return;
        }

        $name = $lostPet->pet_name ?: 'tu mascota';
        $url = route('pet.sightseeings.show', $pair);
        $body = match (true) {
            $verdict->can_hold === true => 'Dice que puede retenerla hasta que llegues. Entrá ya para comunicarte.',
            $verdict->still_there === SighterStillThere::Yes => 'Dice que sigue ahí. Entrá ya para comunicarte.',
            $verdict->shares_contact => 'Compartió su contacto con vos. Entrá para verlo.',
            default => 'Entrá para ver el avistaje y escribirle por mensajes.',
        };

        if ($verdict->quickSightseeing?->is_injured) {
            $body = 'Dice que está herida. '.$body;
        }

        foreach ($lostPet->managers() as $manager) {
            $this->notifier->send($manager, NotificationType::SightingMatchDetected, "Alguien dice que vio a {$name}", $body, $url);
        }

        $recipient = $this->sightingMailer->recipientFor($lostPet);

        if ($recipient !== null) {
            OutboundMail::send(new SighterSaysThisIsIt($lostPet, $pair, $verdict), $recipient);
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new SighterSaysThisIsItTelegram($verdict, $pair));
        } catch (Throwable $e) {
            logger()->error('Could not deliver Telegram message for a sighter verdict: '.$e->getMessage());
        }
    }
}
