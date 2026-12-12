<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Collar;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Facts extends Component
{
    /**
     * @var list<array{label: string, value: string, note: ?string, warning: ?string}>
     */
    public array $chips;

    public ?string $collarLabel;

    public ?string $collarIcon;

    public ?string $collarSwatch;

    public ?string $collarColorText;

    public ?string $collarDescription;

    public ?string $idtagDescription;

    /**
     * The viewer sees details a stranger would not: the family or staff.
     */
    public bool $seesPrivateAccessories;

    /**
     * Details exist that this viewer is not shown.
     */
    public bool $hidesAccessoryDetails;

    /**
     * Remind whoever holds a found pet to check a claimant against the details.
     */
    public bool $showsClaimCheck;

    /**
     * @param  list<string>  $tags
     * @param  list<string>  $tagSuggestions
     */
    public function __construct(
        public Pet $pet,
        public object $postModel,
        public ?Carbon $expiresAt = null,
        public array $tags = [],
        public bool $canEditTags = false,
        public array $tagSuggestions = [],
    ) {
        $this->chips = $this->buildChips();
        $this->collarLabel = $this->collarLabel();
        $this->collarIcon = $this->collarIcon();

        $viewer = auth()->user();
        $viewer = $viewer instanceof User ? $viewer : null;

        $this->collarSwatch = $this->showsCollarDetails() ? $pet->collarSwatchColor($viewer) : null;
        $this->collarColorText = $this->showsCollarDetails() && $this->collarSwatch === null ? $pet->visibleCollarColor($viewer) : null;
        $this->collarDescription = $this->showsCollarDetails() ? $pet->visibleCollarDescription($viewer) : null;
        $this->idtagDescription = $pet->idtag === IdTag::YES->value ? $pet->visibleIdtagDescription($viewer) : null;
        $this->seesPrivateAccessories = $pet->seesPrivateAccessories($viewer);
        $this->hidesAccessoryDetails = ! $pet->canSeeAccessoryDetails($viewer) && $this->showsCollarDetails();
        $this->showsClaimCheck = $this->seesPrivateAccessories
            && $pet->foundPet !== null
            && (filled($this->collarDescription) || filled($this->idtagDescription) || filled($this->collarSwatch) || filled($this->collarColorText));
    }

    private function collarLabel(): ?string
    {
        return match ($this->pet->collar) {
            Collar::YES->value => 'Lleva collar',
            Collar::NO->value => 'Sin collar',
            Collar::UNDETERMINED->value => 'Collar indeterminado',
            default => null,
        };
    }

    private function collarIcon(): ?string
    {
        return match ($this->pet->collar) {
            Collar::YES->value => '🏷️',
            Collar::NO->value => '🚫',
            Collar::UNDETERMINED->value => '❓',
            default => null,
        };
    }

    public function showsCollarDetails(): bool
    {
        return $this->pet->collar === Collar::YES->value;
    }

    /**
     * @return list<array{label: string, value: string, note: ?string, warning: ?string}>
     */
    private function buildChips(): array
    {
        $chips = [];

        $this->addChip($chips, 'Especie', $this->speciesText());

        $this->addChip(
            $chips,
            'Raza',
            $this->pet->breed ?: 'Raza indeterminada',
            $this->pureBredNote(),
            is_null($this->pet->breed_id) ? 'pendiente categorizar' : null,
        );

        $this->addChip($chips, 'Tamaño', $this->sizeText());
        $this->addChip($chips, 'Color', $this->pet->displayColors());
        $this->addChip($chips, 'Sexo', $this->genderText());
        $this->addChip($chips, 'Edad', $this->ageText());
        $this->addChip($chips, 'Pelaje', $this->coatLengthText());
        $this->addChip($chips, 'Cola', $this->tailLengthText());

        if (auth()->check()) {
            $this->addChip($chips, 'Esterilizada', $this->neuteredText());
            $this->addChip($chips, 'Chapita', $this->idTagText());
        }

        $this->addChip($chips, 'Vencimiento', $this->expiresAt?->format('d/m/Y') ?? 'Sin vencimiento');
        $this->addChip($chips, 'Publicado por', $this->publishedByText());

        return $chips;
    }

    /**
     * @param  list<array{label: string, value: string, note: ?string, warning: ?string}>  $chips
     */
    private function addChip(array &$chips, string $label, ?string $value, ?string $note = null, ?string $warning = null): void
    {
        if (blank($value)) {
            return;
        }

        $chips[] = ['label' => $label, 'value' => $value, 'note' => $note, 'warning' => $warning];
    }

    private function speciesText(): ?string
    {
        return match ($this->pet->species) {
            Species::DOG->value => 'Canino',
            Species::CAT->value => 'Felino',
            default => null,
        };
    }

    private function pureBredNote(): ?string
    {
        return match ($this->pet->is_pure_bred) {
            true => 'Pedigree',
            false => 'Cruza',
            default => null,
        };
    }

    private function sizeText(): ?string
    {
        return match ($this->pet->size) {
            1 => 'Mini / Toy',
            2 => 'Pequeño',
            3 => 'Mediano',
            4 => 'Grande',
            5 => 'Gigante',
            default => null,
        };
    }

    private function genderText(): ?string
    {
        $gender = $this->pet->getGenderText();

        return $gender === '' ? null : ucfirst($gender);
    }

    private function ageText(): ?string
    {
        $age = $this->pet->age();

        if (is_null($age)) {
            return null;
        }

        return trans_choice(':count año|:count años', $age, ['count' => $age]);
    }

    private function coatLengthText(): ?string
    {
        return match ($this->pet->coat_length) {
            0 => 'Sin pelo',
            1 => 'Pelo corto',
            2 => 'Pelo medio',
            3 => 'Pelo largo',
            default => null,
        };
    }

    private function tailLengthText(): ?string
    {
        return match ($this->pet->tail_length) {
            0 => 'Sin cola (cortada)',
            1 => 'Con cola (natural)',
            default => null,
        };
    }

    private function neuteredText(): ?string
    {
        return match ($this->pet->is_neutered) {
            Neutered::YES->value => 'Esterilizada',
            Neutered::NO->value => 'No esterilizada',
            Neutered::UNDETERMINED->value => 'No se sabe',
            default => null,
        };
    }

    private function idTagText(): ?string
    {
        return match ($this->pet->idtag) {
            IdTag::YES->value => 'Con chapita',
            IdTag::NO->value => 'Sin chapita',
            IdTag::UNDETERMINED->value => 'Indeterminado',
            default => null,
        };
    }

    private function publishedByText(): string
    {
        $postUser = $this->postModel->user;

        if (is_null($postUser)) {
            return 'Anónimo';
        }

        return $postUser->username ?? 'Usuario Registrado';
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.facts');
    }
}
