<?php

namespace App\View\Components\Pet\V2;

use App\Enums\PetPostAbility;
use App\Models\Pet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Services\Family\PostFamily;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * "Familia" inside the post's management card: the holder sees who runs the
 * search with them, creates WhatsApp links, removes people and offers the
 * post; co-managers see the same list, can leave and answer an offer.
 */
class FamilyPanel extends Component
{
    public bool $show = false;

    public bool $isHolder = false;

    /**
     * @var Collection<int, PetPostMember>
     */
    public Collection $members;

    /**
     * @var Collection<int, PetPostInvitation>
     */
    public Collection $pendingInvitations;

    public int $seatsLeft = 0;

    public ?string $inviteBlocker = null;

    public ?PetPostMember $offeredMember = null;

    public bool $offeredToViewer = false;

    public ?string $whatsAppUrl = null;

    public function __construct(public Pet $pet)
    {
        $this->members = collect();
        $this->pendingInvitations = collect();

        $user = auth()->user();
        $post = $pet->lostPet ?? $pet->foundPet;

        if ($user === null || $post === null || ! $user->can(PetPostAbility::Manage, $post)) {
            return;
        }

        $family = app(PostFamily::class);

        $this->show = true;
        $this->isHolder = $user->can(PetPostAbility::Own, $post);
        $this->members = $post->coManagers()->with('user')->orderBy('joined_at')->get();
        $this->offeredMember = $this->members->first(fn (PetPostMember $member): bool => $member->transfer_offered_at !== null);
        $this->offeredToViewer = $this->offeredMember?->user->is($user) ?? false;

        if ($this->isHolder) {
            $this->pendingInvitations = $post->familyInvitations()->pending()->latest()->get();
            $this->seatsLeft = $family->seatsLeftWith($this->members->count() + $this->pendingInvitations->count());
            $this->inviteBlocker = $family->inviteBlocker($user, $post, $this->seatsLeft);
        }

        $link = session('family_link');

        if (is_string($link)) {
            $petName = $pet->name ?: 'mi mascota';
            $this->whatsAppUrl = 'https://wa.me/?text='.rawurlencode("Te invito a ayudarme a buscar a {$petName} en Misión Mascota. Entrá a este link para sumarte: {$link}");
        }
    }

    public function shouldRender(): bool
    {
        return $this->show;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.family-panel');
    }
}
