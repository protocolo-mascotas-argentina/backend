<?php

namespace App\Jobs;

use App\Actions\BuildPosterFieldsFromPet;
use App\Actions\GenerateAiPoster;
use App\Actions\GeneratePoster;
use App\Enums\PosterTemplate;
use App\Events\PosterGenerated;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use App\Services\Poster\PetPhotoMaterializer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * One-click, AI-generated poster for an existing pet case: an image model
 * paints the backdrop and the real photo/logo/contact details are composited
 * on top ({@see GenerateAiPoster}).
 *
 * Best-effort: if the AI renderer fails outright the classic deterministic
 * poster is produced instead, so the owner always gets something usable.
 */
class GenerateAiPosterForPetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 240;

    public int $tries = 1;

    public function __construct(
        public Pet $pet,
        public string $submissionUuid,
        public ?int $userId = null,
    ) {}

    public function handle(
        BuildPosterFieldsFromPet $builder,
        GenerateAiPoster $aiGenerator,
        GeneratePoster $classicGenerator,
        PetPhotoMaterializer $photos,
    ): void {
        $assembled = $builder->execute($this->pet);

        if ($assembled === null) {
            logger()->warning('AI poster skipped: pet has no post model', ['pet_id' => $this->pet->id]);

            return;
        }

        $user = $this->userId !== null ? User::find($this->userId) : null;
        $tempPaths = [];

        try {
            $tempPaths = $photos->materialize($this->pet);

            $poster = $this->renderPoster(
                $aiGenerator,
                $classicGenerator,
                $assembled['template'],
                $tempPaths,
                $assembled['fields'],
                $user,
                $assembled['case_key'],
            );

            PosterGenerated::dispatch($poster);

            if (data_get($poster->payload, 'engine') === 'ai') {
                $this->addPosterToGallery($poster, $assembled['template']);
            }
        } finally {
            $photos->cleanup($tempPaths);
        }
    }

    /**
     * Copy the generated AI poster into the pet's "posters" media collection so
     * it shows up in the public "Carteles" gallery on the profile.
     */
    private function addPosterToGallery(PosterImage $poster, PosterTemplate $template): void
    {
        try {
            // Store the story (vertical) in the media library too, so both formats
            // live in the same place and the gallery is self-contained.
            $storyUrl = null;
            if ($poster->vertical_path) {
                $storyUrl = $this->pet
                    ->addMediaFromDisk($poster->vertical_path, $poster->disk)
                    ->preservingOriginal()
                    ->usingName('Cartel historia · MMN '.$this->pet->id)
                    ->usingFileName('cartel-'.$poster->id.'-historia.jpg')
                    ->withCustomProperties(['poster_image_id' => $poster->id])
                    ->toMediaCollection('poster_stories')
                    ->getUrl();
            }

            $this->pet
                ->addMediaFromDisk($poster->square_path, $poster->disk)
                ->preservingOriginal()
                ->usingName('Cartel '.$template->label().' · MMN '.$this->pet->id)
                ->usingFileName('cartel-'.$poster->id.'.jpg')
                ->withCustomProperties([
                    'engine' => 'ai',
                    'template' => $template->value,
                    'poster_image_id' => $poster->id,
                    'story_url' => $storyUrl,
                ])
                ->toMediaCollection('posters');
        } catch (\Throwable $e) {
            logger()->warning('Could not add AI poster to gallery: '.$e->getMessage(), [
                'pet_id' => $this->pet->id,
                'poster_image_id' => $poster->id,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $tempPaths
     * @param  array<string, mixed>  $fields
     */
    private function renderPoster(
        GenerateAiPoster $aiGenerator,
        GeneratePoster $classicGenerator,
        PosterTemplate $template,
        array $tempPaths,
        array $fields,
        ?User $user,
        string $caseKey,
    ): PosterImage {
        try {
            return $aiGenerator->execute($template, $tempPaths, $fields, $user, $this->submissionUuid, $caseKey);
        } catch (\Throwable $e) {
            logger()->warning('AI poster render failed, falling back to classic poster: '.$e->getMessage(), [
                'pet_id' => $this->pet->id,
            ]);

            return $classicGenerator->execute($template, $tempPaths, $fields, $user, $this->submissionUuid, $caseKey);
        }
    }
}
