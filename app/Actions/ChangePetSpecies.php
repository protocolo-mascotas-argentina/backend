<?php

namespace App\Actions;

use App\Jobs\GeneratePostSeoJob;
use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Corrects a case filed under the wrong species: a cat posted through the dog
 * form, or the other way round.
 *
 * The species is copied across several records, so it is fixed in all of them
 * at once: the Pet, its post (Lost/Found/Seen), its credential and the type of
 * every submission that produced the post. The submission payload is left as
 * the family typed it; only the type column moves (LD ⇄ LC, FD ⇄ FC, ...), and
 * `form_id` keeps naming the form that was actually filled.
 *
 * What the old species made meaningful is undone as well: a breed from the
 * other species' catalogue is cleared, and comparisons against pets of the old
 * species are removed because the matching engine never pairs two species.
 * A comparison that already opened a match case is kept and only counted, so
 * the case history is never lost behind the operator's back.
 *
 * @phpstan-type SpeciesChangeSummary array{submissions: int, breed_cleared: bool, comparisons_removed: int, comparisons_kept: int}
 */
class ChangePetSpecies
{
    /**
     * @return SpeciesChangeSummary
     */
    public function forPet(Pet $pet, Species $species, string $reason): array
    {
        $this->guardConcrete($species);

        $previousSpecies = (string) $pet->species;
        $oldSpecies = Species::tryFrom($previousSpecies);

        if ($oldSpecies === $species) {
            throw new InvalidArgumentException("La mascota {$pet->id} ya es {$species->label()}.");
        }

        $post = $pet->getCasePost();

        $summary = DB::transaction(function () use ($pet, $post, $species): array {
            $breedCleared = $this->clearForeignBreed($pet, $species);

            $pet->species = $species->value;
            $pet->save();

            $pet->credential?->update(['species' => $species->value]);

            if ($post === null) {
                return [
                    'submissions' => 0,
                    'breed_cleared' => $breedCleared,
                    'comparisons_removed' => 0,
                    'comparisons_kept' => 0,
                ];
            }

            $post->species = $species->value;
            $post->save();

            $submissions = FormSubmission::query()
                ->where('reportable_type', $post->getMorphClass())
                ->where('reportable_id', $post->getKey())
                ->get()
                ->filter(fn (FormSubmission $submission): bool => $this->moveSubmissionType($submission, $species))
                ->count();

            [$removed, $kept] = $this->dropCrossSpeciesComparisons($post, $species);

            return [
                'submissions' => $submissions,
                'breed_cleared' => $breedCleared,
                'comparisons_removed' => $removed,
                'comparisons_kept' => $kept,
            ];
        });

        if ($post !== null && config('biz.poster_studio.seo_auto', true)) {
            GeneratePostSeoJob::dispatch($post);
        }

        $from = $oldSpecies?->label() ?? $previousSpecies;

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'warn',
                'old_species' => $previousSpecies,
                'new_species' => $species->value,
                'reason' => $reason,
                ...$summary,
            ])
            ->log("cambió la especie de '{$from}' a '{$species->label()}' motivo '{$reason}'");

        return $summary;
    }

    /**
     * A submission already turned into a post is corrected through its pet, so
     * every copy of the species moves together. One still pending only has its
     * type to fix: the processor reads the species from it.
     *
     * @return SpeciesChangeSummary
     */
    public function forSubmission(FormSubmission $submission, Species $species, string $reason): array
    {
        $this->guardConcrete($species);

        $pet = $submission->casePet();

        if ($pet !== null) {
            return $this->forPet($pet, $species, $reason);
        }

        $oldType = $submission->type;

        if (! $this->moveSubmissionType($submission, $species)) {
            throw new InvalidArgumentException("El formulario {$submission->event_id} no se puede pasar a {$species->label()}.");
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($submission)
            ->withProperties([
                'type' => 'warn',
                'token' => $submission->event_id,
                'old_type' => $oldType,
                'new_type' => $submission->type,
                'reason' => $reason,
            ])
            ->log("cambió el tipo del formulario {$submission->event_id} de '{$oldType}' a '{$submission->type}' motivo '{$reason}'");

        return [
            'submissions' => 1,
            'breed_cleared' => false,
            'comparisons_removed' => 0,
            'comparisons_kept' => 0,
        ];
    }

    /**
     * One line for the operator saying what the correction touched beyond the
     * species itself.
     *
     * @param  SpeciesChangeSummary  $summary
     */
    public function describe(Species $species, array $summary): string
    {
        $parts = ["Especie corregida a {$species->label()}."];

        if ($summary['submissions'] > 0) {
            $parts[] = "Formularios actualizados: {$summary['submissions']}.";
        }

        if ($summary['breed_cleared']) {
            $parts[] = 'Se quitó la raza porque pertenecía a la otra especie.';
        }

        if ($summary['comparisons_removed'] > 0) {
            $parts[] = "Comparativas eliminadas: {$summary['comparisons_removed']}.";
        }

        if ($summary['comparisons_kept'] > 0) {
            $parts[] = "Comparativas con caso abierto que se conservaron: {$summary['comparisons_kept']}; revisalas a mano.";
        }

        return implode(' ', $parts);
    }

    private function guardConcrete(Species $species): void
    {
        if (! in_array($species, Species::concrete(), true)) {
            throw new InvalidArgumentException('La especie debe ser perro o gato.');
        }
    }

    /**
     * Breeds live in a per-species catalogue, so a dog breed on a cat is not a
     * guess worth keeping. A free-text breed without a catalogue entry cannot be
     * told apart and stays.
     */
    private function clearForeignBreed(Pet $pet, Species $species): bool
    {
        if ($pet->breed_id === null) {
            return false;
        }

        $breed = Breed::query()->find($pet->breed_id);

        if ($breed !== null && $breed->species === $species->value) {
            return false;
        }

        $pet->breed_id = null;
        $pet->breed = null;
        $pet->is_pure_bred = false;

        return true;
    }

    private function moveSubmissionType(FormSubmission $submission, Species $species): bool
    {
        $target = FormType::tryFrom((string) $submission->type)?->forSpecies($species);

        if ($target === null) {
            return false;
        }

        if ($target->value !== $submission->type) {
            $submission->type = $target->value;
            $submission->save();
        }

        return true;
    }

    /**
     * @return array{0: int, 1: int} removed and kept counts
     */
    private function dropCrossSpeciesComparisons(LostPet|FoundPet|SeenPet $post, Species $species): array
    {
        $removed = 0;
        $kept = 0;

        $pairs = match (true) {
            $post instanceof LostPet => [
                [PetComparison::query()->where('lost_pet_id', $post->id)->with('foundPet.petable', 'matchCase')->get(), 'foundPet'],
                [PetSightseeing::query()->where('lost_pet_id', $post->id)->with('seenPet.petable')->get(), 'seenPet'],
            ],
            $post instanceof FoundPet => [
                [PetComparison::query()->where('found_pet_id', $post->id)->with('lostPet.petable', 'matchCase')->get(), 'lostPet'],
            ],
            $post instanceof SeenPet => [
                [PetSightseeing::query()->where('seen_pet_id', $post->id)->with('lostPet.petable')->get(), 'lostPet'],
            ],
        };

        foreach ($pairs as [$comparisons, $counterpartRelation]) {
            foreach ($comparisons as $comparison) {
                if ($this->counterpartSpecies($comparison->{$counterpartRelation}) === $species->value) {
                    continue;
                }

                if ($comparison instanceof PetComparison && $comparison->matchCase !== null) {
                    $kept++;

                    continue;
                }

                $comparison->delete();
                $removed++;
            }
        }

        return [$removed, $kept];
    }

    private function counterpartSpecies(LostPet|FoundPet|SeenPet|null $counterpart): ?string
    {
        if ($counterpart === null) {
            return null;
        }

        return $counterpart->petable instanceof Pet ? $counterpart->petable->species : $counterpart->species;
    }
}
