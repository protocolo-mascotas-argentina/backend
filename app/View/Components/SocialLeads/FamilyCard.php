<?php

namespace App\View\Components\SocialLeads;

use App\Enums\PetPostAbility;
use App\Enums\SocialLeadVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\SocialLead;
use App\Models\User;
use App\Services\SocialLeads\SocialLeads;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * "Vale la pena revisar" on a case page: social posts someone suspects are
 * about this case, only for its family and staff ({@see SocialLeads}).
 */
class FamilyCard extends Component
{
    /** @var Collection<int, SocialLead> */
    public Collection $open;

    /** @var Collection<int, SocialLead> */
    public Collection $dismissed;

    public bool $canHide = false;

    public bool $canAnswer = false;

    public ?int $petId = null;

    public function __construct(LostPet|FoundPet|SeenPet|null $post, ?User $viewer = null)
    {
        $this->open = collect();
        $this->dismissed = collect();

        $leads = app(SocialLeads::class);

        if (! ($post instanceof LostPet || $post instanceof FoundPet) || ! $leads->canView($viewer, $post)) {
            return;
        }

        $this->petId = $post->petable_id;
        $this->canHide = $leads->canHide($viewer);
        $this->canAnswer = $viewer->can(PetPostAbility::Manage, $post);

        [$this->dismissed, $this->open] = $leads->forCase($post->petable, $viewer)
            ->partition(fn (SocialLead $lead): bool => $lead->family_verdict === SocialLeadVerdict::NotIt);
    }

    public function shouldRender(): bool
    {
        return $this->open->isNotEmpty() || $this->dismissed->isNotEmpty();
    }

    /**
     * "Foto parecida (82 %) · Buscador · 3 personas"
     */
    public function evidence(SocialLead $lead): string
    {
        $parts = array_map(
            fn ($signal): string => $signal->value === 'foto' && $lead->photo_score !== null
                ? $signal->label().' ('.round($lead->photo_score * 100).' %)'
                : $signal->label(),
            $lead->signals(),
        );

        if ($lead->reports_count > 1) {
            $parts[] = $lead->reports_count.' personas';
        }

        return implode(' · ', $parts);
    }

    public function render(): View
    {
        return view('components.social-leads.family-card');
    }
}
