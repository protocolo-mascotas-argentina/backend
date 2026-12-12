<?php

namespace App\View\Components;

use App\Contracts\PetPost;
use App\Enums\PostRecency;
use App\Models\Location;
use App\Models\Pet;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

/**
 * One square photo of the public wall. Carries the whole "basics" payload as
 * data attributes so the quick-view modal opens without a round trip.
 */
class PetWallTile extends Component
{
    /**
     * Inline paw silhouette: ~400 bytes, versus the 37KB PNG the wall used to
     * repeat for every post without a photo.
     */
    public const PLACEHOLDER = 'data:image/svg+xml;charset=utf-8,'
        .'%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E'
        .'%3Crect width=%22100%22 height=%22100%22 fill=%22%23e8e6e1%22/%3E'
        .'%3Cg fill=%22%23b9b4ab%22%3E%3Cellipse cx=%2235%22 cy=%2240%22 rx=%227%22 ry=%229%22/%3E'
        .'%3Cellipse cx=%2250%22 cy=%2234%22 rx=%227%22 ry=%229%22/%3E'
        .'%3Cellipse cx=%2265%22 cy=%2240%22 rx=%227%22 ry=%229%22/%3E'
        .'%3Cellipse cx=%2250%22 cy=%2262%22 rx=%2216%22 ry=%2213%22/%3E%3C/g%3E%3C/svg%3E';

    public function __construct(public PetPost&Model $post) {}

    public function kind(): string
    {
        $kind = $this->post->getAttribute('_kind');

        if (is_string($kind) && $kind !== '') {
            return $kind;
        }

        return $this->post->kind()->value;
    }

    public function kindLabel(): string
    {
        return match ($this->kind()) {
            'found' => 'En tránsito',
            'seen' => 'Avistada',
            default => 'Se busca',
        };
    }

    /**
     * daisyUI semantic accent used for the dot, badge and modal header.
     */
    public function kindAccent(): string
    {
        return match ($this->kind()) {
            'found' => 'success',
            'seen' => 'info',
            default => 'error',
        };
    }

    /**
     * Velitas burning for the post, set by the wall feed in one batch query.
     */
    public function velitasLit(): int
    {
        return (int) $this->post->getAttribute('_velitas');
    }

    /**
     * Network velitas burning for the post (phones passing it hand to hand),
     * set by the wall feed in the same batch.
     */
    public function networkLit(): int
    {
        return (int) $this->post->getAttribute('_network');
    }

    /**
     * Only a family's offer is public; a finder's reward preference never is.
     * Feeds the quick view alone: the tile itself carries no badge, so the grid
     * cannot be skimmed for posts worth targeting.
     */
    public function offersReward(): bool
    {
        return $this->kind() === 'lost' && (bool) $this->post->getAttribute('reward_optin');
    }

    /**
     * Timing badge for the photo.
     */
    public function recency(): ?PostRecency
    {
        return PostRecency::fromDate($this->eventDate());
    }

    public function mmn(): int
    {
        return (int) $this->post->getAttribute('petable_id');
    }

    public function name(): ?string
    {
        $name = trim((string) ($this->post->pet_name ?? ''));

        if ($name === '' || mb_strtolower($name) === 'sin nombre') {
            return null;
        }

        return $name;
    }

    /**
     * Lightest image available, and never heavier than that: the wall shows ~130px
     * cells, so the full-size original is never an acceptable answer here.
     */
    public function thumbnail(): string
    {
        $pet = $this->pet();

        if ($pet?->hasInvalidPhoto()) {
            return self::PLACEHOLDER;
        }

        $media = $pet?->primaryPublicPhoto();

        if ($media?->hasGeneratedConversion('thumb')) {
            return $media->getUrl('thumb');
        }

        $legacyThumb = $this->legacyThumbnailUrl();

        if ($legacyThumb !== null) {
            return $legacyThumb;
        }

        // Bounded 1200px render as a last resort — better a big photo than the raw upload.
        if ($media?->hasGeneratedConversion('optimized')) {
            return $media->getUrl('optimized');
        }

        return self::PLACEHOLDER;
    }

    public function hasPhoto(): bool
    {
        return $this->thumbnail() !== self::PLACEHOLDER;
    }

    private function legacyThumbnailUrl(): ?string
    {
        $token = (string) $this->post->getAttribute('token');

        if ($token === '') {
            return null;
        }

        $path = 'uploads/'.$token.'/thumb.jpg';

        return Storage::exists('public/'.$path) ? asset('storage/'.$path) : null;
    }

    public function speciesEmoji(): string
    {
        return $this->pet()?->getPetEmoji() ?? '🐾';
    }

    public function genderEmoji(): string
    {
        return $this->pet()?->getGenderEmoji() ?? '';
    }

    public function genderText(): string
    {
        $gender = $this->pet()?->getGenderText() ?? '';

        return $gender !== '' ? ucfirst($gender) : 'Sin datos';
    }

    public function area(): string
    {
        $location = $this->post->getRelationValue('location');
        $area = $location instanceof Location ? trim((string) $location->friendly_area) : '';

        return $area !== '' ? $area : 'Zona no informada';
    }

    public function dateLabel(): string
    {
        $date = $this->eventDate();

        if ($date === null) {
            return 'Sin fecha';
        }

        return ucfirst($date->translatedFormat('d \d\e F Y'));
    }

    public function dateRelative(): string
    {
        return $this->eventDate()?->diffForHumans() ?? '';
    }

    public function dateIso(): string
    {
        return $this->eventDate()?->toDateString() ?? '';
    }

    /**
     * Wording of the date row, which differs per post type.
     */
    public function dateCaption(): string
    {
        return match ($this->kind()) {
            'found' => 'Retenida y en tránsito desde',
            'seen' => 'Avistada el',
            default => 'Perdida el',
        };
    }

    public function profileUrl(): string
    {
        return route('pet.profile', $this->mmn());
    }

    public function altText(): string
    {
        $label = $this->name() !== null
            ? $this->kindLabel().': '.$this->name().' (MMN '.$this->mmn().')'
            : $this->kindLabel().' — MMN '.$this->mmn();

        if ($this->velitasLit() > 0) {
            $label .= ' — '.trans_choice('{1} 1 velita encendida|[2,*] :count velitas encendidas', $this->velitasLit(), ['count' => $this->velitasLit()]);
        }

        if ($this->networkLit() > 0) {
            $label .= ' — '.trans_choice('{1} pasó por 1 teléfono|[2,*] pasó por :count teléfonos', $this->networkLit(), ['count' => $this->networkLit()]);
        }

        return $label;
    }

    private function pet(): ?Pet
    {
        $pet = $this->post->getRelationValue('petable');

        return $pet instanceof Pet ? $pet : null;
    }

    private function eventDate(): ?CarbonInterface
    {
        $date = $this->post->occurredAt() ?? $this->post->getAttribute('created_at');

        return $date instanceof CarbonInterface ? $date : null;
    }

    public function render(): View
    {
        return view('components.pet-wall-tile');
    }
}
