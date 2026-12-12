<?php

namespace App\Listeners;

use App\Contracts\Heartbeatable;
use App\Events\PostRenewed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Notifications\PostRenewedNotification;
use App\Services\Renewal\PostRenewalService;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Notification;

class RenewPost
{
    /**
     * Create the event listener.
     */
    public function __construct(protected PostRenewalService $renewalService) {}

    /**
     * Handle the event.
     */
    public function handle(PostRenewed $event): void
    {
        $user = $event->user;
        $posts = $event->posts;

        if ($posts === [] && $event->post !== null) {
            $posts = [$event->post];
        }

        if ($posts === []) {
            return;
        }

        foreach ($posts as $post) {
            $daysNum = $this->renewalService->daysFor($post);

            $post->status = PostStatus::ACTIVE->value;
            $post->expires_at = $this->renewalService->nextExpiryFor($post);
            $post->expiry_reminder_sent_at = null;

            if ($post instanceof Heartbeatable) {
                $post->registerHeartbeat(1);
            }

            $post->search_reminder_sent_at = now();
            $post->bump();
            $post->save();

            $postType = match (get_class($post)) {
                LostPet::class => 'perdida',
                FoundPet::class => 'encontrada',
                default => 'publicación',
            };

            $petName = $post->pet_name ?: ($post->petable?->name ?: 'esta mascota');

            activity()
                ->causedBy($user)
                ->performedOn($post)
                ->withProperties([
                    'type' => 'info',
                    'pet_id' => $post->petable_id,
                    'post_type' => $postType,
                    'days_renewed' => $daysNum,
                    'new_expiry_date' => $post->expires_at->format('Y-m-d'),
                ])
                ->log("renovó la publicación de mascota {$postType} de {$petName} por {$daysNum} días más");
        }

        if ($event->quiet) {
            return;
        }

        Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new PostRenewedNotification($posts));
    }
}
