<?php

namespace App\Services\Journey;

use App\Enums\DashboardPersona;
use App\Enums\JourneyStepStatus;
use App\Models\FoundPet;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\JourneyStepState;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Creates the journey of a case and fills it with the steps its arc calls for.
 * Running it again only adds what is missing: steps the family skipped or
 * finished are left exactly as they are, and a step added to the catalog later
 * shows up on cases that are already under way.
 */
class BuildJourney
{
    public function handle(Pet $pet): ?JourneyProgress
    {
        $persona = $this->personaFor($pet);

        if ($persona === null) {
            return null;
        }

        $species = Species::tryFrom((string) $pet->species) ?? Species::ANY;
        $anchor = $this->anchorFor($pet);

        $progress = JourneyProgress::firstOrCreate(
            ['pet_id' => $pet->id],
            [
                'persona' => $persona,
                'species' => $species,
                'anchor_at' => $anchor,
            ],
        );

        $progress->setRelation('pet', $pet);

        $this->addMissingSteps($progress);

        return $progress->load(['states.step']);
    }

    /**
     * Which arc the case walks. Sightings have no journey of their own: the
     * person who saw a pet is not the one searching for it.
     */
    public function personaFor(Pet $pet): ?DashboardPersona
    {
        $post = $pet->getCasePost();

        return match (true) {
            $post instanceof LostPet => DashboardPersona::Family,
            $post instanceof FoundPet => DashboardPersona::Transit,
            default => null,
        };
    }

    /**
     * Day offsets count from when the pet was actually lost or found, not from
     * when someone got around to posting: a case published a week late must not
     * be told to act in the first 48 hours.
     */
    public function anchorFor(Pet $pet): Carbon
    {
        $post = $pet->getCasePost();

        if ($post === null) {
            return Carbon::parse($pet->created_at);
        }

        $anchor = match (true) {
            $post instanceof LostPet => $post->lost_at,
            $post instanceof FoundPet => $post->found_at,
            default => null,
        };

        return Carbon::parse($anchor ?? $post->created_at);
    }

    private function addMissingSteps(JourneyProgress $progress): void
    {
        $known = JourneyStepState::withTrashed()
            ->where('journey_progress_id', $progress->id)
            ->pluck('journey_step_id')
            ->all();

        foreach ($this->catalogFor($progress) as $step) {
            if (in_array($step->id, $known, true)) {
                continue;
            }

            JourneyStepState::create([
                'journey_progress_id' => $progress->id,
                'journey_step_id' => $step->id,
                'status' => JourneyStepStatus::Pending,
                'due_at' => $progress->anchor_at?->copy()->addDays($step->day_offset) ?? now(),
            ]);
        }
    }

    /**
     * @return Collection<int, JourneyStep>
     */
    private function catalogFor(JourneyProgress $progress): Collection
    {
        return JourneyStep::query()
            ->active()
            ->where('persona', $progress->persona->value)
            ->forSpecies($progress->species)
            ->ordered()
            ->get();
    }
}
