<?php

namespace App\Jobs;

use App\Actions\BuildPosterFieldsFromPet;
use App\Actions\GeneratePoster;
use App\Actions\RefinePosterDescription;
use App\Events\PosterGenerated;
use App\Models\Pet;
use App\Models\User;
use App\Services\Poster\PetPhotoMaterializer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * One-click, AI-assisted poster generation for an existing pet case.
 *
 * Runs on the queue because it makes an AI call (description refinement)
 * and renders two images. The AI step is best-effort: if it fails, the
 * poster is still produced from the case's raw description.
 */
class GeneratePosterForPetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;

    public int $tries = 1;

    public function __construct(
        public Pet $pet,
        public string $submissionUuid,
        public ?int $userId = null,
    ) {}

    public function handle(
        BuildPosterFieldsFromPet $builder,
        RefinePosterDescription $refiner,
        GeneratePoster $generator,
        PetPhotoMaterializer $photos,
    ): void {
        $assembled = $builder->execute($this->pet);
        $user = $this->userId !== null ? User::find($this->userId) : null;

        if ($assembled === null) {
            logger()->warning('Quick poster skipped: pet has no post model', ['pet_id' => $this->pet->id]);

            return;
        }

        $template = $assembled['template'];
        $fields = $assembled['fields'];

        $rawDescription = trim((string) ($fields['description'] ?? ''));
        if ($rawDescription !== '' && $user !== null) {
            try {
                $refined = $refiner->execute($template, $rawDescription, [
                    'name' => $fields['name'] ?? null,
                    'gender' => $fields['gender'] ?? null,
                    'zone' => $fields['zone'] ?? null,
                    'province' => $fields['province'] ?? null,
                    'date' => $fields['date'] ?? null,
                    'has_phone' => trim((string) ($fields['phone'] ?? '')) !== '',
                    'photo_count' => count($assembled['photo_urls']),
                ]);

                if ($refined['improved_description'] !== '') {
                    $fields['description'] = $refined['improved_description'];
                }
                $fields['ai_score'] = $refined['score'];
            } catch (\Throwable $e) {
                logger()->warning('Quick poster AI refine failed, using raw description: '.$e->getMessage(), [
                    'pet_id' => $this->pet->id,
                ]);
            }
        }

        $tempPaths = [];

        try {
            $tempPaths = $photos->materialize($this->pet);

            $poster = $generator->execute(
                $template,
                $tempPaths,
                $fields,
                $user,
                $this->submissionUuid,
                $assembled['case_key'],
            );

            PosterGenerated::dispatch($poster);
        } finally {
            $photos->cleanup($tempPaths);
        }
    }
}
