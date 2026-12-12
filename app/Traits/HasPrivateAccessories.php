<?php

namespace App\Traits;

use App\Contracts\PetPost;
use App\Enums\PetPostAbility;
use App\Enums\PetPostKind;
use App\Models\User;
use App\Utils\Enums\Collar;
use App\Utils\Enums\TagFacet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Tags\Tag;

/**
 * Audience-aware access to what a pet was wearing.
 *
 * On a lost or found post the collar's colour and description, the text on the
 * chapita and the accessory tags are how a family proves the animal is theirs.
 * Shown to everyone, they hand a scammer the answers to the questions a finder
 * should be asking. Whether there is a collar or a chapita stays public: it
 * helps strangers spot the pet and proves nothing.
 *
 * Sightings keep everything public: nobody holds the animal, so there is
 * nothing to claim, and the collar is what lets the family recognise it.
 *
 * Read these values through the accessors below rather than the columns.
 * AccessoryPrivacyGuardTest fails when a new call site reads the columns.
 */
trait HasPrivateAccessories
{
    public const string PRIVATE_DETAILS_PERMISSION = 'view private pet details';

    /**
     * Tell the pet which post it is being shown through, so listings of many
     * posts don't look each pet's post up again to know whether it is private.
     */
    public function viewedThrough(PetPost&Model $post): static
    {
        $kind = $post->kind();

        $this->setRelation('lostPet', $kind === PetPostKind::Lost ? $post : null);
        $this->setRelation('foundPet', $kind === PetPostKind::Found ? $post : null);
        $this->setRelation('seenPet', $kind === PetPostKind::Seen ? $post : null);

        return $this;
    }

    /**
     * Whether this pet's accessory details are reserved for verifying ownership.
     */
    public function hasPrivateAccessories(): bool
    {
        return $this->lostPet !== null || $this->foundPet !== null;
    }

    /**
     * The family that published the case, or staff verifying a claim.
     */
    public function canSeeAccessoryDetails(?User $viewer): bool
    {
        if (! $this->hasPrivateAccessories()) {
            return true;
        }

        if ($viewer === null) {
            return false;
        }

        if ($viewer->can(self::PRIVATE_DETAILS_PERMISSION)) {
            return true;
        }

        $post = $this->getCasePost();

        return $post !== null && $viewer->can(PetPostAbility::Manage, $post);
    }

    /**
     * Whether this viewer sees details a stranger would not, so the page can tell
     * them those are private.
     */
    public function seesPrivateAccessories(?User $viewer): bool
    {
        return $this->hasPrivateAccessories() && $this->canSeeAccessoryDetails($viewer);
    }

    public function visibleCollarColor(?User $viewer): ?string
    {
        return $this->canSeeAccessoryDetails($viewer) ? $this->collar_color : null;
    }

    public function visibleCollarDescription(?User $viewer): ?string
    {
        return $this->canSeeAccessoryDetails($viewer) ? $this->collar_description : null;
    }

    public function visibleIdtagDescription(?User $viewer): ?string
    {
        return $this->canSeeAccessoryDetails($viewer) ? $this->idtag_description : null;
    }

    /**
     * The collar colour as a CSS hex, for a swatch.
     */
    public function collarSwatchColor(?User $viewer): ?string
    {
        $color = $this->visibleCollarColor($viewer);

        if (! $color || ! preg_match('/^#?[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color)) {
            return null;
        }

        return str_starts_with($color, '#') ? $color : '#'.$color;
    }

    /**
     * Collar description safe for anyone: listings, widgets, social previews,
     * printed flyers and partner feeds.
     */
    public function publicCollarDescription(): ?string
    {
        return $this->visibleCollarDescription(null);
    }

    public function publicCollarColor(): ?string
    {
        return $this->visibleCollarColor(null);
    }

    public function publicIdtagDescription(): ?string
    {
        return $this->visibleIdtagDescription(null);
    }

    /**
     * One line about the collar safe for anyone, or null when nobody said.
     */
    public function publicCollarSummary(): ?string
    {
        return match ($this->collar) {
            Collar::YES->value => filled($description = $this->publicCollarDescription())
                ? 'Collar: '.$description
                : 'Lleva collar',
            Collar::NO->value => 'Sin collar',
            default => null,
        };
    }

    /**
     * @return Collection<int, Tag>
     */
    public function visibleTags(?User $viewer): Collection
    {
        /** @var Collection<int, Tag> $tags */
        $tags = $this->tags;

        if ($this->canSeeAccessoryDetails($viewer)) {
            return $tags;
        }

        return $tags
            ->reject(fn (Tag $tag): bool => TagFacet::fromType($tag->type) === TagFacet::Accesorio)
            ->values();
    }

    /**
     * @return list<string>
     */
    public function visibleTagNames(?User $viewer): array
    {
        return $this->visibleTags($viewer)->pluck('name')->values()->all();
    }

    /**
     * @return list<string>
     */
    public function publicTagNames(): array
    {
        return $this->visibleTagNames(null);
    }
}
