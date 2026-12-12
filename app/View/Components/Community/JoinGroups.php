<?php

namespace App\View\Components\Community;

use App\Enums\PetPostAbility;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Community\CommunityInvites;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Invitation to the official WhatsApp group and Telegram community, shown to
 * the family of a lost or found case right where they manage it: after the
 * form is submitted and on their own post.
 */
class JoinGroups extends Component
{
    public string $whatsappUrl = '';

    public string $telegramUrl = '';

    public bool $visible;

    public bool $isFound;

    public function __construct(
        CommunityInvites $invites,
        public ?FormSubmission $formSubmission = null,
        public LostPet|FoundPet|SeenPet|null $post = null,
        public ?string $petName = null,
    ) {
        $this->isFound = $post instanceof FoundPet
            || in_array(FormType::tryFrom((string) $formSubmission?->type), [FormType::FOUND_DOG, FormType::FOUND_CAT], true);

        $this->visible = $invites->isConfigured() && $this->hasAccess($invites);

        if ($this->visible) {
            $this->whatsappUrl = $invites->whatsappUrl();
            $this->telegramUrl = $invites->telegramUrl();

            $petName ??= $formSubmission?->fromPayload('pet_name') ?? $post?->pet_name;
            $this->petName = filled($petName) ? trim((string) $petName) : null;
        }
    }

    private function hasAccess(CommunityInvites $invites): bool
    {
        if ($this->formSubmission !== null) {
            return $invites->isCaseSubmission($this->formSubmission);
        }

        return ($this->post instanceof LostPet || $this->post instanceof FoundPet)
            && $this->post->status === PostStatus::ACTIVE->value
            && (Auth::user()?->can(PetPostAbility::Manage, $this->post) ?? false);
    }

    /**
     * @return list<string>
     */
    public function benefits(): array
    {
        return $this->isFound
            ? ['Familias que buscan a su mascota ven tu caso', 'Avisos de posibles coincidencias al instante', 'Ayuda con tránsito y orientación del equipo']
            : ['Más gente difundiendo en tu zona', 'Avisos de coincidencias y avistajes al instante', 'Contención y consejos de quienes ya lo vivieron'];
    }

    public function offersBoth(): bool
    {
        return $this->whatsappUrl !== '' && $this->telegramUrl !== '';
    }

    public function shouldRender(): bool
    {
        return $this->visible;
    }

    public function render(): View
    {
        return view('components.community.join-groups');
    }
}
