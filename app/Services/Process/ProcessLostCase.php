<?php

namespace App\Services\Process;

use App\Actions\ActivateLostPostOnPublish;
use App\Enums\PetPostKind;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;
use Carbon\Carbon;
use Exception;

/**
 * A family reporting a missing pet. The only case kind that refuses a
 * submission looking like one already published, and the only one that carries
 * a contribution to settle.
 */
abstract class ProcessLostCase extends ProcessPetPost
{
    protected function kind(): PetPostKind
    {
        return PetPostKind::Lost;
    }

    protected function acceptsFormTypes(): array
    {
        return [FormType::LOST_DOG->value, FormType::LOST_CAT->value];
    }

    protected function shouldSkip(array $request, Carbon $date): bool
    {
        if (($request['duplicate_dismissed'] ?? null) === 'Y') {
            return false;
        }

        $petName = $request['pet_name'];
        $breedId = $request['pet_breed_id'] ?? null;

        $alreadyPosted = resolve(IsLostPetAlreadyPosted::class)->check(
            $this->species()->value,
            $petName,
            $request['pet_gender'],
            $breedId,
            $date,
        );

        if ($alreadyPosted) {
            logger()->info("Potentially duplicate post '{$petName}'({$breedId})");
        }

        return $alreadyPosted;
    }

    protected function attributesFor(array $request): array
    {
        return [
            'storytelling' => $this->getStorytellingFromRequest($request),
            'reserved_details' => $this->getReservedDetailsFromRequest($request),
            'inbox_choice' => $this->getInboxChoiceFromRequest($request),
            'background_id' => $this->getBackgroundChoiceFromRequest($request),
            'prayers_optin' => $this->getPrayersOptinFromRequest($request),
            'search_walks_opted_in_at' => $this->getSearchWalksOptedInAtFromRequest($request),
            'expires_at' => now()->addDays(ActivateLostPostOnPublish::VISIBLE_DAYS),
        ];
    }

    /**
     * The post goes live for free right away; extras are offered afterwards.
     * A failed activation must not undo the processing: the post exists and a
     * moderator can still activate it.
     */
    protected function afterProcessing(FormSubmission $formSubmission, LostPet|FoundPet|SeenPet $post): void
    {
        if (! $post instanceof LostPet) {
            return;
        }

        try {
            $this->activateLostPostOnPublish->execute($post);
        } catch (Exception $e) {
            logger()->error("Failed to activate lost post {$post->id} on publish: {$e->getMessage()}");
        }
    }
}
