<?php

namespace App\Services\ContactUnlock;

use App\Enums\ContactUnlockVerdict;
use App\Enums\NotificationType;
use App\Models\Contact;
use App\Models\ContactUnlock;
use App\Models\User;
use App\Notifications\ContactUnlockCapReachedTelegram;
use App\Services\Notifications\UserNotifier;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Hands a family the contact details of the post matching theirs, once the
 * gate says so. Each first look is logged, counts against the caps and tells
 * the other family, once per pair, who looked at their details.
 */
class ContactUnlocker
{
    public function __construct(
        private readonly ContactUnlockGate $gate,
        private readonly UserNotifier $notifier,
    ) {}

    public function reveal(User $viewer, ContactUnlockPair $pair): ?Contact
    {
        $verdict = $this->gate->verdict($viewer, $pair);

        if ($verdict === ContactUnlockVerdict::CapReached) {
            $this->alertStaffOfCap($viewer);
        }

        if ($verdict !== ContactUnlockVerdict::Unlockable) {
            return null;
        }

        $firstForPair = ! ContactUnlock::query()
            ->where('pair_type', $pair->pair->getMorphClass())
            ->where('pair_id', $pair->pair->id)
            ->where('target_post_type', $pair->targetPost->getMorphClass())
            ->where('target_post_id', $pair->targetPost->id)
            ->exists();

        $unlock = ContactUnlock::query()->firstOrCreate([
            'user_id' => $viewer->id,
            'target_post_type' => $pair->targetPost->getMorphClass(),
            'target_post_id' => $pair->targetPost->id,
        ], [
            'viewer_post_type' => $pair->viewerPost->getMorphClass(),
            'viewer_post_id' => $pair->viewerPost->id,
            'pair_type' => $pair->pair->getMorphClass(),
            'pair_id' => $pair->pair->id,
        ]);

        activity()
            ->causedBy($viewer)
            ->performedOn($pair->targetPost->petable ?? $pair->targetPost)
            ->withProperties(['type' => 'info', 'pair' => (string) $pair->pair, 'first' => $unlock->wasRecentlyCreated])
            ->log('visualizó datos de contacto por coincidencia');

        if ($firstForPair) {
            $this->tellTheOtherFamily($pair);
        }

        return $pair->targetPost->contact;
    }

    private function tellTheOtherFamily(ContactUnlockPair $pair): void
    {
        $body = $pair->isMutual()
            ? 'Una familia con un aviso muy parecido al tuyo vio tus datos de contacto. Vos también podés ver los suyos desde su aviso.'
            : 'La familia que busca una mascota parecida a la que viste vio tus datos de contacto. Puede que te escriba.';

        $url = $pair->viewerPost->petable ? route('pet.profile', $pair->viewerPost->petable) : null;

        foreach ($this->gate->targetManagers($pair->targetPost) as $manager) {
            $this->notifier->send($manager, NotificationType::MatchDetected, 'Una familia con un aviso parecido vio tus datos', $body, $url);
        }
    }

    private function alertStaffOfCap(User $viewer): void
    {
        if (! Cache::add("contact-unlock:cap-alert:{$viewer->id}:".now()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new ContactUnlockCapReachedTelegram($viewer));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram message for a contact unlock cap: '.$e->getMessage());
        }
    }
}
