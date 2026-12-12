<?php

namespace App\Services\Credential;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Who is allowed to turn a published pet into an IDM.
 *
 * Prefilling exposes the family's own contact details, so the door is narrow:
 * the person who owns the post, an operator, or someone who followed the signed
 * invitation we mailed them after their reunion.
 */
class CredentialClaimService
{
    public function __construct(private CredentialPrefillService $prefill)
    {
        // ...
    }

    public function canClaim(Pet $pet, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->can('manage posts')) {
            return true;
        }

        return $this->ownerId($pet) === $user->id;
    }

    public function ownerId(Pet $pet): ?int
    {
        return $this->prefill->sourcePost($pet)?->user_id;
    }

    /**
     * A pet may only carry one live document.
     */
    public function alreadyHasCredential(Pet $pet): bool
    {
        return $pet->credential()->exists();
    }

    /**
     * The link that goes in the post-reunion invitation. It is personal: it
     * lets whoever holds it claim the document for that pet.
     */
    public function inviteUrl(Pet $pet): string
    {
        return URL::temporarySignedRoute(
            'credential.invite',
            now()->addDays((int) config('biz.credential.signed_invite_days', 14)),
            ['pet' => $pet->id],
        );
    }

    /**
     * Guest reunions leave posts with no account attached. When the invited
     * person signs up with the same email the post carries, the post becomes
     * theirs; a post that already has an owner is never reassigned.
     */
    public function bindOwnership(Pet $pet, User $user): bool
    {
        $post = $this->prefill->sourcePost($pet);

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return false;
        }

        if ($post->user_id !== null) {
            return $user->can(PetPostAbility::Own, $post);
        }

        if (! $this->emailMatches($post->contact->email, $user->email)) {
            return false;
        }

        $post->user_id = $user->id;
        $post->save();

        activity()
            ->causedBy($user)
            ->performedOn($post)
            ->withProperties(['type' => 'info'])
            ->log('reclamó la publicación con una invitación de IDM');

        return true;
    }

    private function emailMatches(?string $postEmail, ?string $userEmail): bool
    {
        if (empty($postEmail) || empty($userEmail)) {
            return false;
        }

        return mb_strtolower(trim($postEmail)) === mb_strtolower(trim($userEmail));
    }
}
