<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\User;
use App\Services\Family\PostFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The page a WhatsApp invitation link opens, and the one an invitation to an
 * account opens from the bell. Link guests see who invited them and are sent
 * through login or sign-up (and the signup step) back here; the intended URL
 * carries them, so nothing about the token is kept elsewhere.
 */
class FamilyInvitationController extends Controller
{
    public function __construct(private readonly PostFamily $family) {}

    public function show(Request $request, string $token): View|RedirectResponse
    {
        $invitation = $this->family->findInvitation($token);
        $user = $request->user();

        if ($user instanceof User && ! $user->hasVerifiedEmail()) {
            return redirect()->guest(route('verification.notice'));
        }

        $post = $invitation?->post;

        if (! $invitation instanceof PetPostInvitation || (! $post instanceof LostPet && ! $post instanceof FoundPet)) {
            return view('family.invitation', ['post' => null, 'invitation' => null, 'blocker' => PostFamily::INVALID_INVITATION]);
        }

        if (! $user instanceof User) {
            $request->session()->put('url.intended', route('family.invitation.show', $token));
        }

        return view('family.invitation', [
            'acceptUrl' => route('family.invitation.accept', $token),
            'declineUrl' => route('family.invitation.decline', $token),
            'invitation' => $invitation,
            'post' => $post,
            'blocker' => $user instanceof User
                ? $this->family->acceptBlocker($invitation, $user)
                : ($invitation->isPending() ? null : PostFamily::INVALID_INVITATION),
        ]);
    }

    /**
     * An invitation addressed to the signed-in account, opened from the bell.
     */
    public function showForAccount(Request $request, PetPostInvitation $invitation): View
    {
        $invitation->load('post.petable', 'post.user', 'creator', 'invitedUser');
        $post = $invitation->post;
        $isTheirs = $invitation->isForAccount() && $invitation->invitedUser?->is($request->user());

        if (! $isTheirs || (! $post instanceof LostPet && ! $post instanceof FoundPet)) {
            return view('family.invitation', ['post' => null, 'invitation' => null, 'blocker' => PostFamily::INVALID_INVITATION]);
        }

        return view('family.invitation', [
            'acceptUrl' => route('family.account-invitation.accept', $invitation),
            'declineUrl' => route('family.account-invitation.decline', $invitation),
            'invitation' => $invitation,
            'post' => $post,
            'blocker' => $this->family->acceptBlocker($invitation, $request->user()),
        ]);
    }

    public function acceptForAccount(Request $request, PetPostInvitation $invitation): RedirectResponse
    {
        $blocker = $this->family->acceptBlocker($invitation, $request->user());

        if ($blocker !== null) {
            return redirect()->route('family.account-invitation.show', $invitation)->with('family_error', $blocker);
        }

        return $this->join($invitation, $request->user());
    }

    public function declineForAccount(Request $request, PetPostInvitation $invitation): RedirectResponse
    {
        if ($this->family->acceptBlocker($invitation, $request->user()) === null) {
            $this->family->decline($invitation, $request->user());
        }

        return redirect()->route('home')->with('success', 'Listo, rechazaste la invitación.');
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->family->findInvitation($token);
        $user = $request->user();

        $blocker = $invitation instanceof PetPostInvitation
            ? $this->family->acceptBlocker($invitation, $user)
            : PostFamily::INVALID_INVITATION;

        if ($blocker !== null) {
            return redirect()->route('family.invitation.show', $token)->with('family_error', $blocker);
        }

        return $this->join($invitation, $user);
    }

    public function decline(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->family->findInvitation($token);

        if ($invitation instanceof PetPostInvitation && $this->family->acceptBlocker($invitation, $request->user()) === null) {
            $this->family->decline($invitation, $request->user());
        }

        return redirect()->route('home')->with('success', 'Listo, rechazaste la invitación.');
    }

    private function join(PetPostInvitation $invitation, User $user): RedirectResponse
    {
        $this->family->accept($invitation, $user);

        /** @var LostPet|FoundPet $post */
        $post = $invitation->post;

        return redirect()->to(route('pet.profile', $post->petable_id).'#familia')
            ->with('family', 'Ya sos parte de la familia del aviso. Podés gestionarlo y responder los mensajes.');
    }
}
