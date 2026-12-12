<?php

namespace App\View\Components\Pet\V2;

use App\Enums\PetPostAbility;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\CaseReview\CaseReviewAccess;
use App\Services\Reunions\ReunionWall;
use App\Utils\Enums\FoundPetCareFlag;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\Utils\Instagram\InstagramHandle;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class OwnerTools extends Component
{
    public bool $canManage;

    public bool $isActive;

    public bool $isDeceased;

    public bool $isLostPet;

    public bool $isFoundPet;

    public bool $showDesist;

    public string $desistTitle;

    public bool $showAdopted;

    public bool $showCareFlags;

    /**
     * A family offers a reward from here once the post is live, never while
     * first reporting.
     */
    public bool $showReward;

    public bool $offersReward;

    public ?int $rewardAmount;

    public ?string $rewardText;

    /**
     * @var array<int, array{value: string, label: string, helper: string, raised: bool, reason: ?string, takesReason: bool}>
     */
    public array $careFlags;

    public bool $canEditPet;

    public bool $canSystem;

    public bool $canInstagram;

    public bool $canUploadMedia;

    public bool $canReposition;

    public bool $canAddSighting;

    public bool $canFullPhotoSearch;

    public bool $showHuellar;

    /**
     * "Estado de la búsqueda" is offered to the owner of every lost post.
     */
    public bool $showSearchReport;

    public bool $showCaseReview;

    public bool $showCard;

    /**
     * The pet's IDM if it already has one; otherwise the offer to issue it.
     */
    public ?PetCredential $credential;

    public bool $showCredentialOffer;

    /**
     * Once reunited, the owner decides whether the reunion shows on the
     * community wall; it does by default.
     */
    public bool $showReunionsWallToggle = false;

    public bool $reunionsWallHidden = false;

    public ?string $reunionsWallUrl = null;

    /**
     * Whether other search platforms receive this post (MEIDAM-AR Intercambio).
     * Shared unless the owner says no; imported posts never offer the choice.
     */
    public bool $showExchangeConsent = false;

    public bool $exchangeShared = false;

    /**
     * Whether the family may say if we publish the case on our Instagram.
     */
    public bool $showInstagramConsent = false;

    public bool $instagramAllowed = true;

    public bool $instagramMention = false;

    public ?string $instagramHandle = null;

    /**
     * Whether the owner is counted in for the caminatas solidarias of their
     * zone. Offered on active lost and found posts only.
     */
    public bool $showSearchWalks = false;

    public bool $searchWalksOptedIn = false;

    /**
     * The open letter inviting the barrio to walk, for posts already counted in.
     */
    public bool $showSearchWalksLetter = false;

    public function __construct(
        public Pet $pet,
        public bool $isOwner,
        public string $postStatus,
    ) {
        $user = auth()->user();
        $lostPet = $pet->lostPet;

        $this->canReposition = $user?->can('reposition post') ?? false;
        $this->canEditPet = $user?->can('edit pet') ?? false;
        $this->canSystem = $user?->can('system') ?? false;
        $this->canInstagram = $user?->can('instagram') ?? false;
        $this->canUploadMedia = $user?->can('upload pet media') ?? false;

        $this->isLostPet = ! is_null($lostPet);
        $this->isFoundPet = ! is_null($pet->foundPet);
        $this->isActive = $postStatus === PostStatus::ACTIVE->value;
        $this->isDeceased = $postStatus === PostStatus::DECEASED->value;

        $casePost = $pet->getCasePost();
        $isHolder = $user !== null && $casePost !== null && $user->can(PetPostAbility::Own, $casePost);

        $this->canManage = $isOwner || $this->canReposition || $this->canSystem;

        $this->canAddSighting = $this->isLostPet && ($user?->can('manage posts') ?? false);

        $this->canFullPhotoSearch = ($user?->can('manage posts') ?? false)
            && config('biz.photo_similarity.enabled')
            && $pet->getCasePost() !== null;

        $this->showDesist = ($this->isLostPet || $this->isFoundPet)
            && $this->isActive
            && $this->canManage;

        $this->desistTitle = $this->isFoundPet ? 'Dar de baja la publicación' : 'Desistir búsqueda';

        $this->showAdopted = ! is_null($pet->foundPet)
            && $this->isActive
            && $this->canManage;

        $this->showCareFlags = $this->showAdopted;
        $this->careFlags = $this->showCareFlags ? $this->buildCareFlags($pet) : [];

        $this->showReward = $this->isLostPet
            && $this->isActive
            && ($isHolder || ($user?->can('manage posts') ?? false) || $this->canSystem);
        $this->offersReward = $lostPet?->offersReward() ?? false;
        $this->rewardAmount = $lostPet?->reward_amount;
        $this->rewardText = $lostPet?->reward_text;

        $this->showHuellar = $this->canSystem && $this->isLostPet;

        $this->showSearchReport = $this->isLostPet && ($isOwner || $this->canSystem);

        $this->showCaseReview = $this->isLostPet && app(CaseReviewAccess::class)->canView($user, $lostPet);

        $this->credential = $pet->credential;

        /*
         * The IDM is offered from the pet's own page, never inside an open
         * emergency: the family sees it once their case is not active any more.
         */
        $this->showCredentialOffer = $isHolder
            && $this->credential === null
            && ! $this->isActive
            && in_array($pet->species, [Species::DOG->value, Species::CAT->value], true);

        if ($postStatus === PostStatus::REUNITED->value && ($isOwner || $this->canSystem)) {
            $wall = app(ReunionWall::class);
            $subject = $wall->subjectForPet($pet);

            if ($subject !== null) {
                $this->showReunionsWallToggle = true;
                $this->reunionsWallHidden = $subject->isHiddenFromReunionsWall();
                $this->reunionsWallUrl = route('reunions.visibility', ['type' => $wall->typeOf($subject), 'id' => $subject->id]);
            }
        }

        $post = $pet->getCasePost();

        if ($post !== null && $post->canBeSharedWithPartners() && ($isHolder || ($user?->can('manage posts') ?? false) || $this->canSystem)) {
            $this->showExchangeConsent = true;
            $this->exchangeShared = $post->isSharedWithPartners();
        }

        if ($post !== null && $post->canBeOnInstagram() && ($isHolder || ($user?->can('manage posts') ?? false) || $this->canSystem)) {
            $this->showInstagramConsent = true;
            $this->instagramAllowed = $post->allowsInstagram();
            $this->instagramMention = $post->allowsInstagramMention();
            $this->instagramHandle = InstagramHandle::normalize($post->contact->instagram);
        }

        $walkingPost = $lostPet ?? $pet->foundPet;

        if ($walkingPost !== null && $this->isActive && ($isOwner || ($user?->can('manage posts') ?? false) || $this->canSystem)) {
            $this->showSearchWalks = true;
            $this->searchWalksOptedIn = $walkingPost->wantsSearchWalks();
            $this->showSearchWalksLetter = $this->searchWalksOptedIn;
        }

        $this->showCard = $this->showReunionsWallToggle
            || $this->showExchangeConsent
            || $this->showInstagramConsent
            || $this->showSearchWalks
            || $this->canManage
            || $this->showSearchReport
            || $this->showCaseReview
            || $this->showReward
            || $this->canEditPet
            || $this->canUploadMedia
            || $this->canInstagram
            || $this->canAddSighting
            || $this->canFullPhotoSearch
            || $this->showCredentialOffer
            || $this->credential !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.owner-tools');
    }

    /**
     * Current state of the tránsito care needs, ready for the toggle form.
     *
     * @return array<int, array{value: string, label: string, helper: string, raised: bool, reason: ?string, takesReason: bool}>
     */
    private function buildCareFlags(Pet $pet): array
    {
        $post = $pet->foundPet;

        return array_map(fn (FoundPetCareFlag $flag): array => [
            'value' => $flag->value,
            'label' => $flag->label(),
            'helper' => $this->careFlagHelper($flag),
            'raised' => $post->hasCareFlag($flag),
            'reason' => $post->careFlagReason($flag),
            'takesReason' => ! is_null($flag->reasonColumn()),
        ], FoundPetCareFlag::cases());
    }

    private function careFlagHelper(FoundPetCareFlag $flag): string
    {
        return match ($flag) {
            FoundPetCareFlag::Adoption => 'Se muestra en la ficha y en el catálogo. La publicación sigue activa por si aparece su familia.',
            FoundPetCareFlag::Transit => 'Avisá que no podés seguir cuidándola y necesitás un hogar temporal que la reciba.',
        };
    }
}
