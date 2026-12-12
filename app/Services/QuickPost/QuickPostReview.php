<?php

namespace App\Services\QuickPost;

use App\Enums\FormFunnelStage;
use App\Enums\PetPostKind;
use App\Jobs\CompletePetAttributesJob;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Services\Forms\FormFunnel;
use App\Services\Process\IsLostPetAlreadyPosted;
use Illuminate\Support\Carbon;

/**
 * The one question that may stand between "Publicar" and the post going out:
 * a lost post that looks like one already published is asked about, because
 * the pipeline would otherwise drop it silently.
 *
 * The photos are no longer checked here: {@see CompletePetAttributesJob}
 * reads them once the post is up, and whatever it cannot tell is asked on
 * "Completá tu publicación".
 */
class QuickPostReview
{
    public function __construct(
        private IsLostPetAlreadyPosted $duplicates,
        private FormFunnel $funnel,
    ) {}

    /**
     * The published lost post this draft seems to repeat, if any.
     */
    public function duplicateOf(PostDraft $draft): ?LostPet
    {
        $payload = (array) $draft->payload;

        if ($draft->kind() !== PetPostKind::Lost
            || ($payload['duplicate_dismissed'] ?? null) === 'Y'
            || blank($payload['pet_name'] ?? null)) {
            return null;
        }

        $duplicate = $this->duplicates->find(
            $draft->species()->value,
            (string) $payload['pet_name'],
            (string) ($payload['pet_gender'] ?? ''),
            null,
            Carbon::createFromDate((int) $payload['year'], (int) $payload['month'], (int) $payload['day']),
        );

        if ($duplicate !== null) {
            $this->funnel->record($draft->event_id, FormFunnelStage::Duplicate);
        }

        return $duplicate;
    }
}
