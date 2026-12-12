<?php

namespace App\Services\Process;

use App\Enums\PetPostKind;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;
use App\Utils\Enums\InboxChoice;
use Illuminate\Support\Arr;

/**
 * Someone holding a pet and looking for its family. Runs longer than a lost
 * post because the finder is keeping the animal in the meantime, and always
 * takes messages: being reachable is the whole point of the post.
 */
abstract class ProcessFoundCase extends ProcessPetPost
{
    private const VISIBLE_DAYS = 60;

    protected function kind(): PetPostKind
    {
        return PetPostKind::Found;
    }

    protected function acceptsFormTypes(): array
    {
        return [FormType::FOUND_DOG->value, FormType::FOUND_CAT->value];
    }

    protected function attributesFor(array $request): array
    {
        return [
            'storytelling' => $this->getStorytellingFromRequest($request),
            'reserved_details' => $this->getReservedDetailsFromRequest($request),
            'inbox_choice' => InboxChoice::YES->value,
            'background_id' => $this->getBackgroundChoiceFromRequest($request),
            'search_walks_opted_in_at' => $this->getSearchWalksOptedInAtFromRequest($request),
            'expires_at' => now()->addDays(self::VISIBLE_DAYS),
            ...$this->rewardColumns($request),
        ];
    }

    /**
     * `found_pets` has no `reward_text` column, unlike `lost_pets`, so the free
     * text a form may carry is dropped here rather than handed to the insert.
     * Mass-assignment guarding used to swallow it silently, which held only for
     * as long as nothing else in the process had unguarded.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    private function rewardColumns(array $request): array
    {
        return Arr::only(
            $this->getRewardFromRequest($request),
            ['reward_optin', 'reward_type', 'reward_amount'],
        );
    }

    /**
     * A found post is live the moment it is processed, so the finder is
     * onboarded straight away.
     */
    protected function afterProcessing(FormSubmission $formSubmission, LostPet|FoundPet|SeenPet $post): void
    {
        $this->dispatchFoundOnboarding($formSubmission);
    }
}
