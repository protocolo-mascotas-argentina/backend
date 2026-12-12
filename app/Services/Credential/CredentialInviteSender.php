<?php

namespace App\Services\Credential;

use App\Mail\CredentialInviteEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Services\Mail\OutboundMail;

/**
 * Turns one reunion into one invitation.
 *
 * Two commands feed it: the rolling one that follows fresh reunions, and the
 * backfill that works through everything that reunited before the IDM existed.
 * Both mark the reunion on the way out, so a family is only ever asked once.
 */
class CredentialInviteSender
{
    public function __construct(
        private CredentialClaimService $claims,
    ) {}

    /**
     * Where this reunion would be invited, or null when there is nothing to
     * invite: no pet, no address, or a document already issued.
     */
    public function recipientFor(ReunitedPet $reunion): ?string
    {
        $post = $this->post($reunion);
        $pet = $post?->petable;
        $email = $post?->contact?->email;

        if (! $pet instanceof Pet || empty($email) || $this->claims->alreadyHasCredential($pet)) {
            return null;
        }

        return $email;
    }

    /**
     * Sends the invitation and returns the address it went to. A reunion that
     * cannot be invited is marked all the same: it is not one to revisit.
     */
    public function send(ReunitedPet $reunion): ?string
    {
        $post = $this->post($reunion);
        $pet = $post?->petable;
        $email = $this->recipientFor($reunion);

        if ($email === null || $post === null || ! $pet instanceof Pet) {
            $this->markInvited($reunion);

            return null;
        }

        OutboundMail::send(new CredentialInviteEmail(
            pet: $pet,
            signedUrl: $this->claims->inviteUrl($pet),
            ownerName: $post->contact->firstname ?? 'familia',
            photoUrl: $this->photoUrl($post, $pet),
        ), $email);

        $this->markInvited($reunion);

        return $email;
    }

    public function markInvited(ReunitedPet $reunion): void
    {
        $reunion->forceFill(['credential_invited_at' => now()])->save();
    }

    private function post(ReunitedPet $reunion): LostPet|FoundPet|null
    {
        return $reunion->lost ?? $reunion->found;
    }

    /**
     * A photo of the pet that came home, or nothing: the placeholder that
     * stands in for a broken picture reads worse than no picture at all.
     */
    private function photoUrl(LostPet|FoundPet $post, Pet $pet): ?string
    {
        if ($pet->hasInvalidPhoto()) {
            return null;
        }

        return $post->getThumbnailURL();
    }
}
