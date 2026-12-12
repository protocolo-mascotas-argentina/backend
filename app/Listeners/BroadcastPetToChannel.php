<?php

namespace App\Listeners;

use App\Events\PetBroadcastReady;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Notifications\BroadcastPetPost;
use App\Services\QuickPost\UnverifiedPosts;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Announces a new post on the community Telegram channel. A post whose
 * account has not confirmed its e-mail waits: {@see UnverifiedPosts::release()}
 * sends it once they do.
 */
class BroadcastPetToChannel implements ShouldQueue
{
    public function __construct(private UnverifiedPosts $unverifiedPosts) {}

    public function handle(PetBroadcastReady $event): void
    {
        if (! $event->post instanceof SeenPet && $this->unverifiedPosts->isUnconfirmed($event->post)) {
            $this->unverifiedPosts->holdBroadcast($event->post);

            return;
        }

        $this->broadcast($event->post);
    }

    public function broadcast(LostPet|FoundPet|SeenPet $post): void
    {
        $chatId = config('services.telegram-bot-api.channel_chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new BroadcastPetPost($post));
        } catch (Exception $e) {
            logger()->error('Error enviando difusión Telegram de la mascota: '.$e->getMessage());
        }
    }
}
