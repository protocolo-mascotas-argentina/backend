<?php

namespace App\Services\Ownership;

use App\Enums\NotificationType;
use App\Enums\PetPostAbility;
use App\Enums\PostOwnershipOfferOrigin;
use App\Mail\PostOwnershipChanged;
use App\Mail\PostOwnershipOffered;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetCredential;
use App\Models\PetPostMember;
use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Posts\FreeLostPostPolicy;
use App\Services\Inbox\Inbox;
use App\Services\Notifications\UserNotifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Every rule of handing a lost, found or seen post to another account. The
 * team offers it (the recipient accepts or declines within
 * {@see self::OFFER_DAYS} days) or hands it over at once. Payments, calco
 * packages and the original form submission stay with whoever made them;
 * credentials and the message threads follow the post.
 */
class PostOwnershipTransfer
{
    public const int OFFER_DAYS = 7;

    public const string INVALID_OFFER = 'Esta oferta ya no está vigente. Si la necesitás, pedile al equipo que la vuelva a enviar.';

    public function __construct(
        private readonly Inbox $inbox,
        private readonly UserNotifier $notifier,
        private readonly FreeLostPostPolicy $freeLostPosts,
    ) {}

    /**
     * The account a staff member typed: an exact email or a numeric id.
     */
    public function findRecipient(string $query): ?User
    {
        $query = trim($query);

        if ($query === '') {
            return null;
        }

        if (ctype_digit($query)) {
            return User::query()->find((int) $query);
        }

        return User::query()->where('email', $query)->first();
    }

    /**
     * Why the post cannot go to this account, or null when it can.
     */
    public function recipientBlocker(LostPet|FoundPet|SeenPet $post, ?User $recipient, bool $ignoreLostPostLimit = false): ?string
    {
        if (! $recipient instanceof User) {
            return 'No encontramos una cuenta con ese email o número. Pedile a la persona que se registre primero.';
        }

        if ($recipient->can(PetPostAbility::Own, $post)) {
            return 'Esa cuenta ya está a cargo de este aviso.';
        }

        if ($recipient->isBanned()) {
            return 'Esa cuenta está bloqueada.';
        }

        if (! $recipient->hasCompletedSignup()) {
            return 'Esa cuenta todavía no terminó de registrarse.';
        }

        if ($post instanceof LostPet && ! $ignoreLostPostLimit && ! $this->freeLostPosts->allows($recipient, $post)) {
            return 'Esa cuenta ya tiene un aviso de mascota perdida a su nombre. Marcá "ignorar el límite" si igual corresponde.';
        }

        return null;
    }

    /**
     * Offers the post to the recipient; an earlier pending offer is withdrawn.
     */
    public function offer(User $staff, LostPet|FoundPet|SeenPet $post, User $recipient, PostOwnershipTerms $terms): PostOwnershipOffer
    {
        $offer = DB::transaction(function () use ($staff, $post, $recipient, $terms): PostOwnershipOffer {
            $this->withdrawPending($staff, $post);

            return $this->record($staff, $post, $recipient, $terms);
        });

        $this->log($staff, $post, "le ofreció el aviso a {$recipient->name} (#{$recipient->id}): {$terms->reason}", $offer);
        $this->notifier->send($recipient, NotificationType::PostFamily, "Te ofrecen quedarte a cargo del aviso de {$this->petName($post)}", 'Entrá al aviso para aceptar o rechazar.', $this->postUrl($post));
        Mail::to($recipient->email)->queue(new PostOwnershipOffered($offer));

        return $offer;
    }

    /**
     * Hands the post over without asking, for instance to the holder's own
     * new account.
     */
    public function transferNow(User $staff, LostPet|FoundPet|SeenPet $post, User $recipient, PostOwnershipTerms $terms): PostOwnershipOffer
    {
        $offer = DB::transaction(function () use ($staff, $post, $recipient, $terms): PostOwnershipOffer {
            $this->withdrawPending($staff, $post);

            return $this->record($staff, $post, $recipient, $terms);
        });

        $this->complete($offer, $post, $staff);

        $this->notifier->send($recipient, NotificationType::PostFamily, "Quedaste a cargo del aviso de {$this->petName($post)}", 'El equipo de Misión Mascota te pasó el aviso.', $this->postUrl($post));
        Mail::to($recipient->email)->queue(new PostOwnershipChanged($offer, forNewHolder: true));

        return $offer;
    }

    public function pendingFor(LostPet|FoundPet|SeenPet $post): ?PostOwnershipOffer
    {
        return PostOwnershipOffer::query()->forPost($post)->pending()->with('toUser')->latest('id')->first();
    }

    public function pendingOfferTo(User $user, LostPet|FoundPet|SeenPet $post): ?PostOwnershipOffer
    {
        $offer = $this->pendingFor($post);

        return $offer?->toUser->is($user) ? $offer : null;
    }

    /**
     * Every offer and handover of the post, newest first.
     *
     * @return Collection<int, PostOwnershipOffer>
     */
    public function history(LostPet|FoundPet|SeenPet $post): Collection
    {
        return PostOwnershipOffer::query()
            ->forPost($post)
            ->with(['fromUser', 'toUser', 'offeredBy', 'cancelledBy'])
            ->latest('id')
            ->get();
    }

    /**
     * Why the recipient cannot take the post now, or null when they can. The
     * account is checked again: it may have been banned, or taken another lost
     * post, since the offer was made.
     */
    public function acceptBlocker(PostOwnershipOffer $offer, User $user): ?string
    {
        $post = $offer->post;

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return self::INVALID_OFFER;
        }

        if (! $offer->isPending() || ! $offer->toUser->is($user)) {
            return self::INVALID_OFFER;
        }

        return $this->recipientBlocker($post, $user, $offer->ignore_lost_post_limit);
    }

    public function accept(PostOwnershipOffer $offer, User $user): void
    {
        /** @var LostPet|FoundPet|SeenPet $post */
        $post = $offer->post;

        $this->complete($offer, $post, $user);
    }

    public function decline(PostOwnershipOffer $offer, User $user): void
    {
        if (! $offer->isPending() || ! $offer->toUser->is($user)) {
            return;
        }

        $offer->update(['declined_at' => now()]);

        /** @var LostPet|FoundPet|SeenPet $post */
        $post = $offer->post;

        $this->log($user, $post, 'prefirió no quedarse a cargo del aviso', $offer);

        if ($offer->offeredBy instanceof User) {
            $this->notifier->send($offer->offeredBy, NotificationType::PostFamily, "{$user->name} prefirió no quedarse a cargo de {$this->petName($post)}", null, $this->postUrl($post));
        }
    }

    public function cancel(User $staff, PostOwnershipOffer $offer): void
    {
        if (! $offer->isPending()) {
            return;
        }

        $offer->update(['cancelled_at' => now(), 'cancelled_by_user_id' => $staff->id]);

        /** @var LostPet|FoundPet|SeenPet $post */
        $post = $offer->post;

        $this->log($staff, $post, "retiró la oferta del aviso a {$offer->toUser->name}", $offer);
    }

    private function record(User $staff, LostPet|FoundPet|SeenPet $post, User $recipient, PostOwnershipTerms $terms): PostOwnershipOffer
    {
        return PostOwnershipOffer::query()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'origin' => PostOwnershipOfferOrigin::Staff,
            'from_user_id' => $post->user_id,
            'to_user_id' => $recipient->id,
            'offered_by_user_id' => $staff->id,
            'reason' => $terms->reason,
            'keep_previous_holder' => $terms->keepPreviousHolder,
            'use_recipient_contact' => $terms->useRecipientContact,
            'ignore_lost_post_limit' => $terms->ignoreLostPostLimit,
            'expires_at' => now()->addDays(self::OFFER_DAYS),
        ]);
    }

    private function withdrawPending(User $staff, LostPet|FoundPet|SeenPet $post): void
    {
        PostOwnershipOffer::query()
            ->forPost($post)
            ->pending()
            ->update(['cancelled_at' => now(), 'cancelled_by_user_id' => $staff->id]);
    }

    /**
     * The recipient becomes the holder. On lost and found posts the former
     * holder stays as co-manager when the team chose so (even past the seat
     * limit) and otherwise leaves the post's threads; any family offer is
     * dropped.
     */
    private function complete(PostOwnershipOffer $offer, LostPet|FoundPet|SeenPet $post, User $actor): void
    {
        $previous = $post->user;
        $recipient = $offer->toUser;
        $hasFamily = ! $post instanceof SeenPet;
        $keepsPrevious = $hasFamily && $offer->keep_previous_holder && $previous instanceof User;

        DB::transaction(function () use ($offer, $post, $previous, $recipient, $hasFamily, $keepsPrevious): void {
            $locked = PostOwnershipOffer::query()->lockForUpdate()->findOrFail($offer->id);

            abort_unless($locked->isPending(), 410, self::INVALID_OFFER);

            $offer->update(['accepted_at' => now()]);

            if ($hasFamily) {
                $post->coManagers()->where('user_id', $recipient->id)->delete();
                $post->coManagers()->whereNotNull('transfer_offered_at')->update(['transfer_offered_at' => null]);
            }

            $attributes = ['user_id' => $recipient->id];

            if ($offer->use_recipient_contact) {
                $attributes['contact_id'] = Contact::query()->create([
                    'firstname' => $recipient->name,
                    'email' => $recipient->email,
                    'mobile' => $recipient->phone,
                    'user_id' => $recipient->id,
                ])->id;
            }

            $post->forceFill($attributes)->save();

            if ($keepsPrevious) {
                PetPostMember::query()->create([
                    'post_type' => $post->getMorphClass(),
                    'post_id' => $post->getKey(),
                    'user_id' => $previous->id,
                    'added_by_user_id' => $offer->offered_by_user_id,
                    'joined_at' => now(),
                    'was_holder_at' => now(),
                ]);
            }

            if ($previous instanceof User) {
                PetCredential::query()
                    ->where('petable_type', $post->petable_type)
                    ->where('petable_id', $post->petable_id)
                    ->where('user_id', $previous->id)
                    ->update(['user_id' => $recipient->id]);
            }
        });

        $post->unsetRelation('user');

        if ($hasFamily) {
            $post->unsetRelation('coManagers');
        }

        $this->inbox->seatInPostThreads($recipient, $post);

        if ($previous instanceof User && ! $keepsPrevious) {
            $this->inbox->unseatFromPostThreads($previous, $post);
        }

        $from = $previous instanceof User ? "{$previous->name} (#{$previous->id})" : 'nadie';
        $this->log($actor, $post, "el aviso pasó de {$from} a {$recipient->name} (#{$recipient->id}): {$offer->reason}", $offer);

        if ($previous instanceof User) {
            $body = $keepsPrevious ? 'Seguís en la familia del aviso.' : 'El equipo de Misión Mascota le pasó el aviso a otra cuenta.';
            $this->notifier->send($previous, NotificationType::PostFamily, "{$recipient->name} quedó a cargo del aviso de {$this->petName($post)}", $body, $this->postUrl($post));
            Mail::to($previous->email)->queue(new PostOwnershipChanged($offer, forNewHolder: false));
        }

        if ($hasFamily) {
            $post->coManagers()->with('user')->get()
                ->reject(fn (PetPostMember $member): bool => $previous instanceof User && $member->user->is($previous))
                ->each(fn (PetPostMember $member) => $this->notifier->send($member->user, NotificationType::PostFamily, "{$recipient->name} quedó a cargo del aviso de {$this->petName($post)}", null, $this->postUrl($post)));
        }
    }

    private function petName(LostPet|FoundPet|SeenPet $post): string
    {
        return $post->petable?->name ?: 'la mascota';
    }

    private function postUrl(LostPet|FoundPet|SeenPet $post): string
    {
        return route('pet.profile', $post->petable_id);
    }

    private function log(User $user, LostPet|FoundPet|SeenPet $post, string $description, PostOwnershipOffer $offer): void
    {
        activity()
            ->causedBy($user)
            ->performedOn($post->petable ?? $post)
            ->withProperties([
                'type' => 'info',
                'post_type' => $post->getMorphClass(),
                'post_id' => $post->getKey(),
                'ownership_offer_id' => $offer->id,
                'keep_previous_holder' => $offer->keep_previous_holder,
                'use_recipient_contact' => $offer->use_recipient_contact,
                'ignore_lost_post_limit' => $offer->ignore_lost_post_limit,
            ])
            ->log($description);
    }
}
