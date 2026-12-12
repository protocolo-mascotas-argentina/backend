<?php

namespace App\Services\Family;

use App\Enums\BannedIdentifierType;
use App\Enums\NotificationType;
use App\Enums\PetPostAbility;
use App\Enums\ReputationAction;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\User;
use App\Services\Bans\BanList;
use App\Services\Posts\FreeLostPostPolicy;
use App\Services\Inbox\Inbox;
use App\Services\Notifications\UserNotifier;
use App\Services\Reputation\ReputationGate;
use App\Settings\FamilySettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Every rule of a post's family in one place: who may invite, join, leave,
 * remove and hand the post over. The holder stays the post's `user_id`;
 * co-managers are {@see PetPostMember} rows. Joining happens through a
 * one-use link or an invitation to an existing account's bell; nothing is
 * ever emailed.
 */
class PostFamily
{
    public const string INVALID_INVITATION = 'Esta invitación ya no es válida. Pedile un link nuevo a quien te invitó.';

    public function __construct(
        private readonly FamilySettings $settings,
        private readonly Inbox $inbox,
        private readonly UserNotifier $notifier,
        private readonly ReputationGate $reputation,
        private readonly FreeLostPostPolicy $freeLostPosts,
    ) {}

    /**
     * Seats taken by co-managers and by invitations still waiting to be used.
     */
    public function seatsTaken(LostPet|FoundPet $post): int
    {
        return $post->coManagers()->count() + $post->familyInvitations()->pending()->count();
    }

    public function seatsLeft(LostPet|FoundPet $post): int
    {
        return $this->seatsLeftWith($this->seatsTaken($post));
    }

    /**
     * Seats left when the co-managers and pending invitations are already in
     * hand, so a page that lists them does not count them again.
     */
    public function seatsLeftWith(int $seatsTaken): int
    {
        return max(0, $this->settings->maxCoManagers - $seatsTaken);
    }

    /**
     * Why the person cannot create an invitation link, or null when they can.
     * Pass $seatsLeft when the caller already counted them.
     */
    public function inviteBlocker(User $user, LostPet|FoundPet $post, ?int $seatsLeft = null): ?string
    {
        if (! $user->can(PetPostAbility::Own, $post)) {
            return 'Solo quien publicó el aviso puede invitar a la familia.';
        }

        if ($this->reputation->denies($user, ReputationAction::InviteFamily)) {
            return ReputationGate::BLOCKED_MESSAGE;
        }

        if ($post->status !== PostStatus::ACTIVE->value) {
            return 'El aviso no está activo, así que no se pueden sumar personas nuevas.';
        }

        if (($seatsLeft ?? $this->seatsLeft($post)) === 0) {
            return 'Ya no quedan lugares en la familia de este aviso.';
        }

        return null;
    }

    /**
     * Creates a one-use invitation and returns the plain token. Only its hash
     * is stored, so the link can be shown just this once.
     */
    public function invite(User $owner, LostPet|FoundPet $post): string
    {
        $token = Str::random(40);

        PetPostInvitation::query()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'token_hash' => PetPostInvitation::hashToken($token),
            'created_by_user_id' => $owner->id,
            'expires_at' => now()->addHours($this->settings->invitationHours),
        ]);

        $this->log($owner, $post, 'creó un link para sumar a la familia del aviso');

        return $token;
    }

    /**
     * Why the holder cannot invite this email, or null when they can. Only
     * answers what the holder already knows (their own email, people already
     * in the family), never whether an account exists.
     */
    public function inviteAccountBlocker(User $owner, LostPet|FoundPet $post, string $email): ?string
    {
        $blocker = $this->inviteBlocker($owner, $post);

        if ($blocker !== null) {
            return $blocker;
        }

        $normalized = BanList::normalizeEmail($email);

        if (BanList::normalizeEmail((string) $owner->email) === $normalized) {
            return 'Ese es tu email: el aviso ya está a tu nombre.';
        }

        $isMember = $post->coManagers()->with('user')->get()
            ->contains(fn (PetPostMember $member): bool => BanList::normalizeEmail((string) $member->user->email) === $normalized);

        return $isMember ? 'Esa persona ya es parte de la familia del aviso.' : null;
    }

    /**
     * Invites an account by email, through the bell only. Every email gets the
     * same treatment on the holder's side: a pending row with a masked address.
     * Only an existing account that is not banned and not blocked by the
     * holder is actually told. Asking twice for the same address reuses the
     * pending invitation.
     */
    public function inviteAccount(User $owner, LostPet|FoundPet $post, string $email): void
    {
        $hash = hash('sha256', BanList::normalizeEmail($email));

        if ($post->familyInvitations()->pending()->where('invited_email_hash', $hash)->exists()) {
            return;
        }

        $invitee = User::query()->where('email', Str::lower(trim($email)))->first();

        if ($invitee instanceof User && ($invitee->isBanned() || $this->inbox->hasBlocked($owner, $invitee))) {
            $invitee = null;
        }

        $invitation = PetPostInvitation::query()->create([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'token_hash' => PetPostInvitation::hashToken(Str::random(40)),
            'invited_email_hash' => $hash,
            'invited_email_masked' => BanList::mask(BannedIdentifierType::Email, $email),
            'invited_user_id' => $invitee?->id,
            'created_by_user_id' => $owner->id,
            'expires_at' => now()->addHours($this->settings->invitationHours),
        ]);

        $this->log($owner, $post, "invitó a {$invitation->invited_email_masked} a la familia del aviso");

        if ($invitee instanceof User) {
            $this->notifier->send(
                $invitee,
                NotificationType::PostFamily,
                "{$owner->name} te invita a buscar a {$this->petName($post)}",
                'Entrá para sumarte a la familia del aviso.',
                route('family.account-invitation.show', $invitation),
            );
        }
    }

    public function findInvitation(string $token): ?PetPostInvitation
    {
        return PetPostInvitation::query()
            ->with('post.petable', 'post.user', 'creator')
            ->where('token_hash', PetPostInvitation::hashToken($token))
            ->first();
    }

    /**
     * Why the person cannot take the invitation, or null when they can. Banned
     * accounts and people the holder blocked get the same generic answer as a
     * dead link, so nobody learns why.
     */
    public function acceptBlocker(PetPostInvitation $invitation, User $user): ?string
    {
        $post = $invitation->post;

        if (! $post instanceof LostPet && ! $post instanceof FoundPet) {
            return self::INVALID_INVITATION;
        }

        if ($user->can(PetPostAbility::Own, $post)) {
            return 'Ya sos quien publicó este aviso.';
        }

        if ($post->isCoManagedBy($user)) {
            return 'Ya sos parte de la familia de este aviso.';
        }

        if (! $invitation->isPending() || $post->status !== PostStatus::ACTIVE->value || $user->isBanned()) {
            return self::INVALID_INVITATION;
        }

        if ($invitation->isForAccount() && ! $invitation->invitedUser?->is($user)) {
            return self::INVALID_INVITATION;
        }

        $owner = $post->user;

        if ($owner instanceof User && $this->inbox->hasBlocked($owner, $user)) {
            return self::INVALID_INVITATION;
        }

        if ($post->coManagers()->count() >= $this->settings->maxCoManagers) {
            return 'La familia de este aviso ya está completa.';
        }

        return null;
    }

    public function accept(PetPostInvitation $invitation, User $user): PetPostMember
    {
        /** @var LostPet|FoundPet $post */
        $post = $invitation->post;

        $member = DB::transaction(function () use ($invitation, $user, $post): PetPostMember {
            $locked = PetPostInvitation::query()->lockForUpdate()->findOrFail($invitation->id);

            abort_unless($locked->isPending(), 410, self::INVALID_INVITATION);

            $locked->update(['accepted_by_user_id' => $user->id, 'accepted_at' => now()]);

            return PetPostMember::query()->create([
                'post_type' => $post->getMorphClass(),
                'post_id' => $post->getKey(),
                'user_id' => $user->id,
                'added_by_user_id' => $invitation->created_by_user_id,
                'joined_at' => now(),
            ]);
        });

        $post->unsetRelation('coManagers');

        $this->inbox->seatInPostThreads($user, $post);
        $this->log($user, $post, 'se sumó a la familia del aviso');
        $this->tell($post->user, $post, "{$user->name} se sumó a la familia de {$this->petName($post)}", 'Ahora puede gestionar el aviso con vos.');

        return $member;
    }

    public function decline(PetPostInvitation $invitation, User $user): void
    {
        if (! $invitation->isPending()) {
            return;
        }

        $invitation->update(['declined_at' => now()]);

        /** @var LostPet|FoundPet $post */
        $post = $invitation->post;

        $this->log($user, $post, 'rechazó la invitación a la familia del aviso');
    }

    public function revoke(User $owner, PetPostInvitation $invitation): void
    {
        if (! $invitation->isPending()) {
            return;
        }

        $invitation->update(['revoked_at' => now()]);

        /** @var LostPet|FoundPet $post */
        $post = $invitation->post;

        $this->log($owner, $post, 'anuló un link de invitación a la familia del aviso');
    }

    /**
     * The holder takes someone out of the family.
     */
    public function remove(User $owner, PetPostMember $member): void
    {
        /** @var LostPet|FoundPet $post */
        $post = $member->post;

        $this->end($member, $post);
        $this->log($owner, $post, "sacó a {$member->user->name} de la familia del aviso");
        $this->tell($member->user, $post, "Ya no gestionás el aviso de {$this->petName($post)}", 'Quien lo publicó te sacó de la familia del aviso.');
    }

    /**
     * The team takes someone out of a family, for instance after a report.
     */
    public function removeByStaff(User $staff, PetPostMember $member): void
    {
        /** @var LostPet|FoundPet $post */
        $post = $member->post;

        $this->end($member, $post);
        $this->log($staff, $post, "el equipo sacó a {$member->user->name} de la familia del aviso");
        $this->tell($member->user, $post, "Ya no gestionás el aviso de {$this->petName($post)}", 'El equipo de Misión Mascota te sacó de la familia del aviso.');
    }

    /**
     * A co-manager steps out. The holder cannot leave: they hand the post
     * over or close it.
     */
    public function leave(User $user, LostPet|FoundPet $post): void
    {
        $member = $post->coManagers()->where('user_id', $user->id)->first();

        if (! $member instanceof PetPostMember) {
            return;
        }

        $this->end($member, $post);
        $this->log($user, $post, 'dejó la familia del aviso');
        $this->tell($post->user, $post, "{$user->name} dejó la familia de {$this->petName($post)}");
    }

    /**
     * Offers the post to one co-manager; any earlier offer is withdrawn.
     */
    public function offerTransfer(User $owner, PetPostMember $member): void
    {
        /** @var LostPet|FoundPet $post */
        $post = $member->post;

        $post->coManagers()->whereNotNull('transfer_offered_at')->update(['transfer_offered_at' => null]);
        $member->update(['transfer_offered_at' => now()]);

        $this->log($owner, $post, "ofreció pasarle el aviso a {$member->user->name}");
        $this->tell($member->user, $post, "Te ofrecen quedarte a cargo del aviso de {$this->petName($post)}", 'Entrá al aviso para aceptar o rechazar.');
    }

    public function cancelTransfer(User $owner, LostPet|FoundPet $post): void
    {
        $post->coManagers()->whereNotNull('transfer_offered_at')->update(['transfer_offered_at' => null]);

        $this->log($owner, $post, 'retiró la oferta de pasar el aviso');
    }

    /**
     * The offered co-manager says no; they stay in the family.
     */
    public function declineTransfer(User $user, LostPet|FoundPet $post): void
    {
        $offer = $this->pendingTransferFor($user, $post);

        if (! $offer instanceof PetPostMember) {
            return;
        }

        $offer->update(['transfer_offered_at' => null]);

        $this->log($user, $post, 'prefirió no quedarse a cargo del aviso');
        $this->tell($post->user, $post, "{$user->name} prefirió no quedarse a cargo de {$this->petName($post)}");
    }

    public function pendingTransferFor(User $user, LostPet|FoundPet $post): ?PetPostMember
    {
        return $post->coManagers()
            ->where('user_id', $user->id)
            ->whereNotNull('transfer_offered_at')
            ->first();
    }

    /**
     * Why the co-manager cannot take the post over, or null when they can.
     * Taking over a lost post counts against the one lost post per account,
     * and handing it away does not free the former holder's slot.
     */
    public function takeOverBlocker(User $user, LostPet|FoundPet $post): ?string
    {
        if (! $this->pendingTransferFor($user, $post) instanceof PetPostMember) {
            return 'No tenés una oferta para quedarte a cargo de este aviso.';
        }

        if ($post instanceof LostPet && ! $this->freeLostPosts->allows($user, $post)) {
            return 'Ya tenés un aviso de mascota perdida a tu nombre, así que no podés quedarte con otro. Escribinos si necesitás ayuda.';
        }

        return null;
    }

    /**
     * The offered co-manager becomes the holder; the former holder stays in
     * the family as co-manager. Payments keep pointing at whoever paid.
     */
    public function takeOver(User $user, LostPet|FoundPet $post): void
    {
        $previous = $post->user;

        DB::transaction(function () use ($user, $post, $previous): void {
            $post->coManagers()->where('user_id', $user->id)->delete();
            $post->coManagers()->whereNotNull('transfer_offered_at')->update(['transfer_offered_at' => null]);

            $post->forceFill(['user_id' => $user->id])->save();

            if ($previous instanceof User) {
                PetPostMember::query()->create([
                    'post_type' => $post->getMorphClass(),
                    'post_id' => $post->getKey(),
                    'user_id' => $previous->id,
                    'added_by_user_id' => $user->id,
                    'joined_at' => now(),
                    'was_holder_at' => now(),
                ]);
            }
        });

        $post->unsetRelation('coManagers');
        $post->unsetRelation('user');

        $this->log($user, $post, 'quedó a cargo del aviso');
        $this->tell($previous, $post, "{$user->name} quedó a cargo del aviso de {$this->petName($post)}", 'Seguís en la familia del aviso.');
    }

    /**
     * When the holder deletes their account, the longest-standing co-manager
     * inherits each post so the search goes on. Their own seats as co-manager
     * go away.
     *
     * @return int posts handed over
     */
    public function handOverOnAccountDeletion(User $user): int
    {
        $handed = 0;

        foreach ([LostPet::class, FoundPet::class] as $postClass) {
            $postClass::query()
                ->where('user_id', $user->id)
                ->whereHas('coManagers')
                ->with('coManagers.user')
                ->get()
                ->each(function (LostPet|FoundPet $post) use (&$handed): void {
                    $heir = $post->coManagers->sortBy('joined_at')->first();

                    if (! $heir instanceof PetPostMember) {
                        return;
                    }

                    DB::transaction(function () use ($post, $heir): void {
                        $heir->delete();
                        $post->coManagers()->whereNotNull('transfer_offered_at')->update(['transfer_offered_at' => null]);
                        $post->forceFill(['user_id' => $heir->user_id])->save();
                    });

                    $this->log($heir->user, $post, 'heredó el aviso porque quien lo publicó cerró su cuenta');
                    $this->tell($heir->user, $post, "Quedaste a cargo del aviso de {$this->petName($post)}", 'Quien lo publicó cerró su cuenta y el aviso pasó a vos.');
                    $handed++;
                });
        }

        $this->dropMemberships($user);

        return $handed;
    }

    /**
     * Takes the person out of every family they are in (account banned or deleted).
     */
    public function dropMemberships(User $user): void
    {
        PetPostMember::query()
            ->where('user_id', $user->id)
            ->with('post', 'user')
            ->get()
            ->each(function (PetPostMember $member): void {
                $post = $member->post;

                if ($post instanceof LostPet || $post instanceof FoundPet) {
                    $this->end($member, $post);
                } else {
                    $member->delete();
                }
            });
    }

    private function end(PetPostMember $member, LostPet|FoundPet $post): void
    {
        $member->update(['transfer_offered_at' => null]);
        $member->delete();
        $post->unsetRelation('coManagers');

        $this->inbox->unseatFromPostThreads($member->user, $post);
    }

    private function petName(LostPet|FoundPet $post): string
    {
        return $post->petable?->name ?: 'la mascota';
    }

    private function tell(?User $user, LostPet|FoundPet $post, string $title, ?string $body = null): void
    {
        if (! $user instanceof User) {
            return;
        }

        $this->notifier->send($user, NotificationType::PostFamily, $title, $body, route('pet.profile', $post->petable_id));
    }

    private function log(User $user, LostPet|FoundPet $post, string $description): void
    {
        activity()
            ->causedBy($user)
            ->performedOn($post->petable ?? $post)
            ->withProperties(['type' => 'info', 'post_type' => $post->getMorphClass(), 'post_id' => $post->getKey()])
            ->log($description);
    }
}
