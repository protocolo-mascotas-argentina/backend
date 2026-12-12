<?php

namespace App\Listeners;

use App\Events\FoundPostActivated;
use App\Mail\FoundPetOnboardingEmail;
use App\Services\Mail\OutboundMail;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendFoundPetOnboardingEmail implements ShouldQueue
{
    /**
     * Onboard the finder of a freshly activated found pet post with the next
     * steps. Guarded by onboarding_sent_at so reprocessing never double-sends.
     */
    public function handle(FoundPostActivated $event): void
    {
        $post = $event->post;

        if ($post->onboarding_sent_at !== null) {
            return;
        }

        $recipient = $post->user?->email ?? $post->contact?->email;

        if (! $recipient) {
            return;
        }

        $contactName = $post->user?->name ?? $post->contact?->firstname ?? 'Hola';

        OutboundMail::send(new FoundPetOnboardingEmail(
            post: $post,
            contactName: $contactName,
            petProfileUrl: route('pet.profile', $post->petable_id),
        ), $recipient);

        $post->forceFill(['onboarding_sent_at' => now()])->saveQuietly();
    }
}
