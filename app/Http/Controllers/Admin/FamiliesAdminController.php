<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Services\Family\FamilyRoster;
use App\Services\Family\PostFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The team's view of post families: totals, every post that had a family and
 * the story of each one. Moderators can take someone out or revoke an
 * invitation; everything else stays with the family.
 */
class FamiliesAdminController extends Controller
{
    public function __construct(
        private readonly FamilyRoster $roster,
        private readonly PostFamily $family,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('admin.families.index', [
            'stats' => $this->roster->stats(),
            'families' => $this->roster->families($search !== '' ? $search : null),
            'search' => $search,
        ]);
    }

    public function show(string $type, int $id): View
    {
        $post = $this->roster->findPost($type, $id);

        abort_if($post === null, 404);

        $story = $this->roster->story($post);

        return view('admin.families.show', [
            'post' => $post,
            'type' => $type,
            'members' => $story['members'],
            'invitations' => $story['invitations'],
            'activity' => $story['activity'],
            'invitationStates' => $story['invitations']->mapWithKeys(fn (PetPostInvitation $invitation): array => [$invitation->id => $this->roster->invitationState($invitation)]),
        ]);
    }

    public function removeMember(Request $request, string $type, int $id, PetPostMember $member): RedirectResponse
    {
        $post = $this->postOrFail($type, $id);

        abort_unless($member->post_type === $post->getMorphClass() && $member->post_id === $post->getKey(), 404);

        $this->family->removeByStaff($request->user(), $member);

        return redirect()->route('admin.families.show', [$type, $id])
            ->with('success', "{$member->user->name} ya no gestiona el aviso. Le avisamos en la campanita.");
    }

    public function revokeInvitation(Request $request, string $type, int $id, PetPostInvitation $invitation): RedirectResponse
    {
        $post = $this->postOrFail($type, $id);

        abort_unless($invitation->post_type === $post->getMorphClass() && $invitation->post_id === $post->getKey(), 404);

        $this->family->revoke($request->user(), $invitation);

        return redirect()->route('admin.families.show', [$type, $id])->with('success', 'Invitación anulada.');
    }

    private function postOrFail(string $type, int $id): LostPet|FoundPet
    {
        $post = $this->roster->findPost($type, $id);

        abort_if($post === null, 404);

        return $post;
    }
}
