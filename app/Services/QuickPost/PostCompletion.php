<?php

namespace App\Services\QuickPost;

use App\Actions\CompletePetAttributes;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\PetTriage\PetTriageValidatorService;
use App\Services\Process\AgeEstimator\AgeEstimator;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\Species;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * What a published lost or found post still lacks, and the one place that
 * fills it in from the "Completá tu publicación" checklist.
 *
 * The quick form publishes with photos, place and story; size and colour
 * matter most because the matching engine compares on them, so they come
 * first and are the only gaps the last reminder insists on. Everything else
 * makes the post better without being required.
 */
class PostCompletion
{
    /**
     * Gaps in the order the checklist asks them.
     */
    public const GAPS = ['size', 'coat_colors', 'photos', 'collar', 'age', 'breed', 'coat_length'];

    /**
     * Gaps without which the matching engine cannot compare the post.
     */
    public const ESSENTIAL = ['size', 'coat_colors'];

    /**
     * Below this many public photos the checklist suggests adding more.
     */
    public const MIN_PHOTOS = 3;

    /**
     * Gaps answered through the moderators' triage checks, so the family's
     * answer passes the same validation the AI and staff do.
     */
    private const TRIAGE_GAPS = ['size', 'coat_colors', 'coat_length'];

    public function __construct(
        private PetTriageValidatorService $triage,
        private CompletePetAttributes $attributes,
        private AnimalConfig $animalConfig,
        private Breeds $breeds,
        private AgeEstimator $ageEstimator,
    ) {}

    /**
     * @return list<string>
     */
    public function gaps(LostPet|FoundPet $post): array
    {
        $pet = $post->petable;

        if (! $pet instanceof Pet) {
            return [];
        }

        $missingTriage = $this->triage->missingChecksForPet($pet);

        return array_values(array_filter(self::GAPS, fn (string $gap): bool => match ($gap) {
            'size', 'coat_colors', 'coat_length' => in_array($gap, $missingTriage, true),
            'photos' => $pet->publicPhotos()->count() < self::MIN_PHOTOS,
            'collar' => $pet->collar === 'Y' && (blank($pet->collar_color) || blank($pet->collar_description)),
            'age' => $pet->date_of_birth === null,
            'breed' => $pet->breed_id === null,
        }));
    }

    /**
     * @return list<string>
     */
    public function essentialGaps(LostPet|FoundPet $post): array
    {
        return array_values(array_intersect($this->gaps($post), self::ESSENTIAL));
    }

    /**
     * Write one gap's answer.
     *
     * @param  array<string, mixed>  $answer  already validated for that gap
     */
    public function fill(LostPet|FoundPet $post, string $gap, array $answer, User $user): void
    {
        /** @var Pet $pet */
        $pet = $post->petable;

        if (in_array($gap, self::TRIAGE_GAPS, true)) {
            $this->triage->patch($pet, $gap, $this->triagePayload($gap, $answer));
        } else {
            $pet->forceFill($this->petAttributes($post, $gap, $answer))->save();
        }

        activity()
            ->causedBy($user)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'gap' => $gap])
            ->log('completó su aviso');
    }

    /**
     * The quick form's photo check, offered as the pre-selected answer.
     *
     * @return array{size: int|null, coat_color: string|null, coat_length: int|null}
     */
    public function guesses(LostPet|FoundPet $post): array
    {
        $check = PostDraft::query()->where('event_id', $post->token)->value('ai_check');
        $estimates = (array) ($check['estimates'] ?? []);

        return [
            'size' => isset($estimates['size']['guess']['size']) ? (int) $estimates['size']['guess']['size'] : null,
            'coat_color' => $estimates['coat_colors']['guess']['coat_color_1'] ?? null,
            'coat_length' => isset($estimates['coat_length']['guess']['coat_length']) ? (int) $estimates['coat_length']['guess']['coat_length'] : null,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function coatPalette(Pet $pet): array
    {
        return $this->attributes->coatPalette(Species::tryFrom((string) $pet->species));
    }

    /**
     * @return array<int, string>
     */
    public function collarPalette(): array
    {
        return array_map(fn ($color): string => strtoupper((string) $color), (array) $this->animalConfig->getValue('default', 'colors.collar', []));
    }

    /**
     * @return array<int, string> breed id => name
     */
    public function breedOptions(Pet $pet): array
    {
        $species = Species::tryFrom((string) $pet->species) ?? Species::DOG;

        return $this->breeds->getValues($species)->all();
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     */
    private function triagePayload(string $gap, array $answer): array
    {
        return match ($gap) {
            'size' => ['size' => (int) $answer['size']],
            'coat_length' => ['coat_length' => (int) $answer['coat_length']],
            'coat_colors' => [
                'coat_color_1' => $answer['coat_color_1'],
                'coat_color_2' => $answer['coat_color_1'],
                'coat_color_3' => $answer['coat_color_1'],
            ],
            default => throw new InvalidArgumentException("No triage check for gap {$gap}."),
        };
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     */
    private function petAttributes(LostPet|FoundPet $post, string $gap, array $answer): array
    {
        return match ($gap) {
            'collar' => [
                'collar_color' => $answer['collar_color'],
                'collar_description' => $answer['collar_description'],
                'idtag' => $answer['idtag'] ?? null,
                'idtag_description' => $answer['idtag_description'] ?? null,
            ],
            'age' => [
                'date_of_birth' => $this->ageEstimator
                    ->withRefDate(Carbon::parse($post->{$post instanceof LostPet ? 'lost_at' : 'found_at'}))
                    ->estimate($answer['pet_age_estimate'])
                    ->get(),
                'is_exact_dob' => false,
            ],
            'breed' => [
                'breed_id' => (int) $answer['breed_id'],
                'breed' => $this->breedOptions($post->petable)[(int) $answer['breed_id']] ?? null,
            ],
            default => throw new InvalidArgumentException("Gap {$gap} is not written on the pet."),
        };
    }
}
