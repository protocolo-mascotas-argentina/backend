<?php

namespace App\Services\QuickSighting;

use App\Enums\NotificationType;
use App\Enums\SighterAnswer;
use App\Listeners\NudgeStaffAboutSightingReunion;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\SighterVerdict;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Services\Reputation\ReputationLedger;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Staff confirm that a reunion started with a quick sighting: the sighting
 * joins the reunion, its reporter gets the
 * "Su avistaje terminó en un reencuentro" paw signal, and hears about it.
 * Only staff decide: a lost post marked reunited after a "¡es este!" just
 * nudges them ({@see NudgeStaffAboutSightingReunion}).
 */
class SightingReunionCredit
{
    public function __construct(
        private ReputationLedger $reputation,
        private UserNotifier $notifier,
    ) {}

    /**
     * The look-alikes of this sighting whose lost post is already reunited,
     * the ones the sighter said "¡es este!" about first.
     *
     * @return Collection<int, PetSightseeing>
     */
    public function candidates(QuickSightseeing $quickSightseeing): Collection
    {
        if ($quickSightseeing->linked_post_type !== SeenPet::class) {
            return new Collection;
        }

        $vouched = SighterVerdict::query()
            ->where('quick_sightseeing_id', $quickSightseeing->id)
            ->where('answer', SighterAnswer::ThisIsIt)
            ->pluck('pet_sightseeing_id')
            ->flip();

        return PetSightseeing::query()
            ->where('seen_pet_id', $quickSightseeing->linked_post_id)
            ->whereHas('lostPet', fn ($query) => $query->whereNotNull('reunited_pet_id'))
            ->with('lostPet')
            ->get()
            ->sortByDesc(fn (PetSightseeing $pair): int => $vouched->has($pair->id) ? 1 : 0)
            ->values();
    }

    public function isCredited(QuickSightseeing $quickSightseeing): bool
    {
        return $quickSightseeing->linkedPost instanceof SeenPet && $quickSightseeing->linkedPost->reunited_pet_id !== null;
    }

    public function confirm(QuickSightseeing $quickSightseeing, PetSightseeing $pair, User $staff): bool
    {
        $seenPet = $quickSightseeing->linkedPost;
        $lostPet = $pair->lostPet;

        if (! $seenPet instanceof SeenPet
            || $pair->seen_pet_id !== $seenPet->id
            || ! $lostPet instanceof LostPet
            || $lostPet->reunited_pet_id === null) {
            return false;
        }

        $claimed = DB::transaction(function () use ($seenPet, $lostPet): bool {
            $updated = SeenPet::query()
                ->whereKey($seenPet->getKey())
                ->whereNull('reunited_pet_id')
                ->update([
                    'reunited_pet_id' => $lostPet->reunited_pet_id,
                    'reunited_at' => $lostPet->reunited_at ?? now(),
                    'status' => PostStatus::REUNITED->value,
                ]);

            return $updated > 0;
        });

        if (! $claimed) {
            return false;
        }

        $seenPet->refresh();

        activity()
            ->causedBy($staff)
            ->performedOn($seenPet)
            ->withProperties(['type' => 'success', 'lost_pet_id' => $lostPet->id, 'reunited_pet_id' => $lostPet->reunited_pet_id])
            ->log('confirmó que el avistaje llevó al reencuentro');

        $sighter = $quickSightseeing->user;

        if ($sighter === null || $sighter->isBanned()) {
            return true;
        }

        $this->reputation->rebuildUser($sighter);

        $name = $lostPet->pet_name ?: 'La mascota que viste';

        $this->notifier->send(
            $sighter,
            NotificationType::SightingFollowup,
            "¡{$name} volvió a casa gracias a tu avistaje!",
            'Tu perfil suma una huella de confianza. ¡Gracias!',
            route('pet.profile', $lostPet->petable_id),
        );

        return true;
    }
}
