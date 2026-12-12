<?php

namespace App\Services\ReviewList;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use App\Models\ReviewListResponse;
use App\Models\SeenPet;
use App\Services\MatchCase\MatchCaseContactCard;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use App\Utils\WhatsApp\WhatsappNumber;

/**
 * The other side's contact details, handed to a recipient without waiting for
 * anybody: as long as the list is alive, the pair is still open and the other
 * family did not ask to be reached only through the team.
 *
 * Holding a list link counts as having posted (privacy level 2), never as
 * being staff (level 3). Each first look is written down.
 */
class ReviewListContacts
{
    public function mayReveal(ReviewListRecipient $recipient, ReviewListEntry $entry): bool
    {
        if (! $recipient->reviewList->isAlive() || ! $entry->isOpen()) {
            return false;
        }

        $post = $recipient->post;
        $counterpart = $post === null ? null : $entry->otherSideOf($post);

        return $counterpart !== null && in_array((int) $counterpart->privacy_level, [1, 2], true);
    }

    /**
     * Why the details are not offered, for the families that read the page.
     */
    public function withheldReason(ReviewListRecipient $recipient, ReviewListEntry $entry): ?string
    {
        if ($this->mayReveal($recipient, $entry)) {
            return null;
        }

        if (! $recipient->reviewList->isAlive()) {
            return 'La lista venció.';
        }

        if (! $entry->isOpen()) {
            return 'Esta coincidencia ya está cerrada.';
        }

        return 'Esta familia prefiere que la contactemos nosotros. Escribinos y hacemos el puente.';
    }

    public function reveal(ReviewListRecipient $recipient, ReviewListEntry $entry): ?MatchCaseContactCard
    {
        if (! $this->mayReveal($recipient, $entry)) {
            return null;
        }

        $response = ReviewListResponse::query()->firstOrCreate([
            'review_list_entry_id' => $entry->id,
            'review_list_recipient_id' => $recipient->id,
        ]);

        if ($response->contacts_seen_at === null) {
            $response->forceFill(['contacts_seen_at' => now()])->save();

            activity()
                ->causedBy($recipient->user)
                ->performedOn($recipient->reviewList)
                ->withProperties(['type' => 'info', 'recipient_id' => $recipient->id, 'entry_id' => $entry->id])
                ->log('vio los datos de contacto de una lista de revisión');
        }

        return $this->cardFor($entry->otherSideOf($recipient->post));
    }

    public function cardFor(LostPet|FoundPet|SeenPet|null $post): ?MatchCaseContactCard
    {
        if ($post === null) {
            return null;
        }

        /** @var Contact|null $contact */
        $contact = $post->contact;
        $mobile = $contact?->mobile;
        $email = $contact?->email;
        $whatsapp = WhatsappNumber::from($mobile);

        return new MatchCaseContactCard(
            $contact?->fullname ?: 'Familia',
            $mobile ?: null,
            $email ?: null,
            $whatsapp === '' ? null : (new WhatsAppLinkGenerator)->generateLink($whatsapp),
        );
    }
}
