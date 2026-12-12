<?php

namespace App\Listeners;

use App\Events\LostPostActivated;
use App\Mail\LostPetOnboardingEmail;
use App\Services\Mail\OutboundMail;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendLostPetOnboardingEmail implements ShouldQueue
{
    /**
     * Onboard the owner of a freshly activated lost pet post with the next steps.
     * Guarded by onboarding_sent_at so a payment retry never double-sends, and
     * sent to every activated post: the next steps matter most in the first
     * hours.
     */
    public function handle(LostPostActivated $event): void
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

        OutboundMail::send(new LostPetOnboardingEmail(
            post: $post,
            contactName: $contactName,
            petProfileUrl: route('pet.profile', $post->petable_id),
        ), $recipient);

        $post->forceFill(['onboarding_sent_at' => now()])->saveQuietly();
    }
}
