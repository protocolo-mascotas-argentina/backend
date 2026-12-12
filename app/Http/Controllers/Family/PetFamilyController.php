<?php

namespace App\Http\Controllers\Family;

use App\Enums\PetPostAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\InviteFamilyAccountRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Services\Family\PostFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The "Familia" section of a lost or found post: the holder creates and
 * revokes links, removes people and offers the post; co-managers leave or
 * take the post over when it is offered to them. Rules live in {@see PostFamily}.
 */
class PetFamilyController extends Controller
{
    public function __construct(private readonly PostFamily $family) {}

    public function invite(Request $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);
        $blocker = $this->family->inviteBlocker($request->user(), $post);

        if ($blocker !== null) {
            return $this->back($pet)->with('family_error', $blocker);
        }

        $token = $this->family->invite($request->user(), $post);

        return $this->back($pet)
            ->with('family', 'Link creado. Compartilo ahora: por seguridad no lo vamos a volver a mostrar.')
            ->with('family_link', route('family.invitation.show', $token));
    }

    public function inviteAccount(InviteFamilyAccountRequest $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);
        $email = $request->string('email')->toString();
        $blocker = $this->family->inviteAccountBlocker($request->user(), $post, $email);

        if ($blocker !== null) {
            return $this->back($pet)->with('family_error', $blocker);
        }

        $this->family->inviteAccount($request->user(), $post, $email);

        return $this->back($pet)->with('family', 'Si hay una cuenta con ese email, le avisamos en la campanita. La invitación vence en unos días.');
    }

    public function revoke(Request $request, Pet $pet, PetPostInvitation $invitation): RedirectResponse
    {
        $post = $this->postOf($pet);

        abort_unless($request->user()->can(PetPostAbility::Own, $post) && $this->belongsTo($invitation->post_type, $invitation->post_id, $post), 403);

        $this->family->revoke($request->user(), $invitation);

        return $this->back($pet)->with('family', 'Anulaste el link. Ya nadie puede usarlo.');
    }

    public function remove(Request $request, Pet $pet, PetPostMember $member): RedirectResponse
    {
        $post = $this->postOf($pet);

        abort_unless($request->user()->can(PetPostAbility::Own, $post) && $this->belongsTo($member->post_type, $member->post_id, $post), 403);

        $this->family->remove($request->user(), $member);

        return $this->back($pet)->with('family', "{$member->user->name} ya no gestiona el aviso.");
    }

    public function leave(Request $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);

        abort_unless($post->isCoManagedBy($request->user()), 403);

        $this->family->leave($request->user(), $post);

        return redirect()->route('pet.profile', $pet)->with('success', 'Dejaste de gestionar el aviso.');
    }

    public function offerTransfer(Request $request, Pet $pet, PetPostMember $member): RedirectResponse
    {
        $post = $this->postOf($pet);

        abort_unless($request->user()->can(PetPostAbility::Own, $post) && $this->belongsTo($member->post_type, $member->post_id, $post), 403);

        $this->family->offerTransfer($request->user(), $member);

        return $this->back($pet)->with('family', "Le ofrecimos el aviso a {$member->user->name}. Queda a tu nombre hasta que acepte.");
    }

    public function cancelTransfer(Request $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);

        abort_unless($request->user()->can(PetPostAbility::Own, $post), 403);

        $this->family->cancelTransfer($request->user(), $post);

        return $this->back($pet)->with('family', 'Retiraste la oferta. El aviso sigue a tu nombre.');
    }

    public function takeOver(Request $request, Pet $pet): RedirectResponse
    {
        $post = $this->postOf($pet);
        $blocker = $this->family->takeOverBlocker($request->user(), $post);

        if ($blocker !== null) {
            return $this->back($pet)->with('family_error', $blocker);
        }

        $this->family->takeOver($request->user(), $post);

        return $this->back($pet)->with('family', 'Ahora el aviso está a tu nombre.');
    }

    public function declineTransfer(Request $request, Pet $pet): RedirectResponse
    {
        $this->family->declineTransfer($request->user(), $this->postOf($pet));

        return $this->back($pet)->with('family', 'Listo, el aviso sigue a nombre de quien lo publicó.');
    }

    private function postOf(Pet $pet): LostPet|FoundPet
    {
        $post = $pet->lostPet ?? $pet->foundPet;

        abort_if($post === null, 404);

        return $post;
    }

    private function belongsTo(string $type, int $id, LostPet|FoundPet $post): bool
    {
        return $type === $post->getMorphClass() && $id === $post->getKey();
    }

    private function back(Pet $pet): RedirectResponse
    {
        return redirect()->to(route('pet.profile', $pet).'#familia');
    }
}
