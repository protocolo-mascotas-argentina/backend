<?php

namespace App\Listeners;

use App\Enums\SighterAnswer;
use App\Events\PetReunited;
use App\Models\LostPet;
use App\Models\SighterVerdict;
use App\Notifications\SightingReunionPendingTelegram;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * A lost post just reunited after someone who saw the animal said "¡es este!":
 * ask the team whether the sighting led to it, so the sighter can be thanked.
 */
class NudgeStaffAboutSightingReunion
{
    public function handle(PetReunited $event): void
    {
        foreach ($event->posts as $post) {
            if (! $post instanceof LostPet) {
                continue;
            }

            $verdicts = SighterVerdict::query()
                ->where('answer', SighterAnswer::ThisIsIt)
                ->whereHas('petSightseeing', fn ($query) => $query
                    ->where('lost_pet_id', $post->id)
                    ->whereHas('seenPet', fn ($seen) => $seen->whereNull('reunited_pet_id')))
                ->with('quickSightseeing')
                ->get()
                ->unique('quick_sightseeing_id');

            foreach ($verdicts as $verdict) {
                try {
                    Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                        ->notify(new SightingReunionPendingTelegram($post, $verdict->quickSightseeing));
                } catch (Throwable $e) {
                    logger()->error('Could not deliver Telegram message for a sighting reunion: '.$e->getMessage());
                }
            }
        }
    }
}
