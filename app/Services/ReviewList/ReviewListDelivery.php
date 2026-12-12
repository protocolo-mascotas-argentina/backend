<?php

namespace App\Services\ReviewList;

use App\Mail\ReviewListLink;
use App\Mail\ReviewListSent;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Support\Collection;

/**
 * Who a list can go to and how it gets there. A list only ever goes to the
 * families behind its own posts: a free address could carry the other side's
 * phone number to anyone.
 *
 * Sending is a manual act of the team, so it is not held back by the lost pet
 * email gate.
 */
class ReviewListDelivery
{
    /**
     * Every post on the list, once, each with the recipient row it already
     * has (if the list was sent or linked to it before).
     *
     * @return Collection<int, array{post: LostPet|FoundPet|SeenPet, side: string, sideLabel: string, recipient: ?ReviewListRecipient, entries: int}>
     */
    public function audience(ReviewList $reviewList): Collection
    {
        $reviewList->loadMissing(['recipients']);

        /** @var Collection<string, array{post: LostPet|FoundPet|SeenPet, side: string, sideLabel: string, recipient: ?ReviewListRecipient, entries: int}> $audience */
        $audience = collect();

        foreach ($reviewList->entries as $entry) {
            if (! $entry->isVisible()) {
                continue;
            }

            foreach ($entry->posts() as $post) {
                $key = $post->getMorphClass().':'.$post->getKey();

                $current = $audience->get($key, [
                    'post' => $post,
                    'side' => match (true) {
                        $post instanceof LostPet => 'lost',
                        $post instanceof FoundPet => 'found',
                        default => 'seen',
                    },
                    'sideLabel' => match (true) {
                        $post instanceof LostPet => 'Perdido',
                        $post instanceof FoundPet => 'Encontrado',
                        default => 'Avistado',
                    },
                    'recipient' => $reviewList->recipients->first(
                        fn (ReviewListRecipient $recipient): bool => $recipient->post_type === $post->getMorphClass()
                            && $recipient->post_id === $post->getKey()
                    ),
                    'entries' => 0,
                ]);

                $current['entries']++;

                $audience->put($key, $current);
            }
        }

        return $audience->values();
    }

    /**
     * The recipient row for one of the list's posts, created on first use and
     * refreshed with the post's current contact.
     */
    public function recipientFor(ReviewList $reviewList, LostPet|FoundPet|SeenPet $post): ReviewListRecipient
    {
        $post->loadMissing(['contact', 'user']);

        $recipient = ReviewListRecipient::query()->firstOrNew([
            'review_list_id' => $reviewList->id,
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
        ]);

        /** @var Contact|null $contact */
        $contact = $post->contact;

        $recipient->fill([
            'user_id' => $post->user_id,
            'contact_id' => $post->contact_id,
            'email' => $contact?->email ?: $post->user?->email,
            'name' => trim((string) $contact?->fullname) ?: $post->user?->name,
        ])->save();

        $recipient->setRelation('reviewList', $reviewList);

        return $recipient;
    }

    /**
     * Whether the post belongs to one of the list's pairs.
     */
    public function isOnList(ReviewList $reviewList, LostPet|FoundPet|SeenPet $post): bool
    {
        return $reviewList->entries->contains(fn (ReviewListEntry $entry): bool => $entry->involves($post));
    }

    public function send(ReviewListRecipient $recipient, ?User $curator): bool
    {
        if ($recipient->email === null) {
            return false;
        }

        $reviewList = $recipient->reviewList;

        OutboundMail::send(new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()), $recipient->email);

        $recipient->forceFill([
            'sends_count' => $recipient->sends_count + 1,
            'last_sent_at' => now(),
        ])->save();

        if ($reviewList->sent_at === null) {
            $reviewList->forceFill(['sent_at' => now()])->save();
        }

        activity()
            ->causedBy($curator)
            ->performedOn($reviewList)
            ->withProperties(['type' => 'info', 'recipient_id' => $recipient->id])
            ->log('envió una lista de revisión');

        return true;
    }

    /**
     * A link the team copies by hand, for a family reachable only by phone.
     */
    public function copyableLink(ReviewListRecipient $recipient, User $curator): string
    {
        activity()
            ->causedBy($curator)
            ->performedOn($recipient->reviewList)
            ->withProperties(['type' => 'info', 'recipient_id' => $recipient->id])
            ->log('generó un enlace de lista de revisión');

        return $recipient->signedUrl();
    }

    /**
     * The family asked for a new link once theirs lapsed. It only ever goes
     * to the address on file, never to whoever clicked.
     */
    public function resendLink(ReviewListRecipient $recipient): bool
    {
        if (! $recipient->reviewList->isAlive() || ! $recipient->mayRequestLink()) {
            return false;
        }

        OutboundMail::send(new ReviewListLink($recipient->reviewList, $recipient, $recipient->signedUrl()), (string) $recipient->email);

        $recipient->forceFill(['link_requested_at' => now()])->save();

        return true;
    }
}
