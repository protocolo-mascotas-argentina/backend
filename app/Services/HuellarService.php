<?php

namespace App\Services;

use App\Ai\Agents\HuellarAgent;
use App\Enums\AiUsageContext;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Files\Image;

/**
 * Huellar: the photo analysis behind `huellar_details`. Collects a case's
 * photos and its written details and runs {@see HuellarAgent} in-process.
 */
class HuellarService
{
    public function __construct(private AiUsageRecorder $usageRecorder) {}

    /**
     * @return array{success: bool, data: ?array<string, mixed>, error: ?string}
     */
    public function fetchDetails(Pet $pet): array
    {
        $photoPaths = $this->collectPhotoPaths($pet);

        if (empty($photoPaths)) {
            return ['success' => false, 'data' => null, 'error' => 'La mascota no tiene fotos disponibles'];
        }

        $notes = $this->buildNotes($pet);

        return $this->analyze($photoPaths, $notes, $pet, "pet #{$pet->id}");
    }

    /**
     * @return array{success: bool, data: ?array<string, mixed>, error: ?string}
     */
    public function fetchDetailsForQuickSightseeing(QuickSightseeing $quickSightseeing): array
    {
        $photoPaths = $this->collectPhotoPathsForQuickSightseeing($quickSightseeing);

        if (empty($photoPaths)) {
            return ['success' => false, 'data' => null, 'error' => 'El avistamiento no tiene fotos disponibles'];
        }

        $notes = $this->buildNotesForQuickSightseeing($quickSightseeing);

        return $this->analyze($photoPaths, $notes, $quickSightseeing, "quick sightseeing #{$quickSightseeing->id}");
    }

    /**
     * Ask {@see HuellarAgent} about the photos and shape its answer like the
     * old Huellar API did (`{"data": {...}}`), which is what every stored
     * `huellar_details` and its readers expect.
     *
     * @param  array<int, string>  $photoPaths
     * @return array{success: bool, data: ?array<string, mixed>, error: ?string}
     */
    private function analyze(array $photoPaths, string $notes, Model $subject, string $logContext): array
    {
        if (! config('biz.huellar.ai_enabled', true)) {
            return ['success' => false, 'data' => null, 'error' => 'Huellar está deshabilitado'];
        }

        $prompt = 'Analyze the pet in these photos and extract its characteristics.';
        if ($notes !== '') {
            $prompt .= "\n\nInput description provided with the photos:\n".$notes;
        }

        try {
            $response = HuellarAgent::make()->prompt(
                $prompt,
                attachments: array_map(fn (string $path): Image => Image::fromPath($path), $photoPaths),
            );
        } catch (\Throwable $e) {
            Log::error("Huellar analysis failed for {$logContext}: {$e->getMessage()}");

            return ['success' => false, 'data' => null, 'error' => 'Error al analizar con Huellar: '.$e->getMessage()];
        }

        $this->usageRecorder->record(AiUsageContext::Huellar, $response, $subject);

        return ['success' => true, 'data' => ['data' => $this->normalize($response->toArray())], 'error' => null];
    }

    /**
     * Same clean-up the standalone service applied before storing: sentinel
     * values become nulls, the tail becomes 0/1/null.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalize(array $raw): array
    {
        $tail = $raw['tail_length'] ?? null;
        $coatType = $raw['coat_type'] ?? null;
        $collarColor = $raw['collar_color'] ?? null;
        $collarDescription = $raw['collar_description'] ?? null;

        return [
            'species' => $raw['species'] ?? 'U',
            'gender' => $raw['gender'] ?? 'U',
            'age_estimate' => $raw['age_estimate'] ?? 'A',
            'size' => isset($raw['size']) ? (int) $raw['size'] : null,
            'coat_colors' => array_values((array) ($raw['coat_colors'] ?? [])),
            'coat_length' => isset($raw['coat_length']) ? (int) $raw['coat_length'] : null,
            'coat_type' => blank($coatType) || $coatType === 'None' ? null : $coatType,
            'tail_length' => in_array($tail, [0, 1, '0', '1'], true) ? (int) $tail : null,
            'eyes_color' => $raw['eyes_color'] ?? null,
            'distinctive_characteristics' => array_values((array) ($raw['distinctive_characteristics'] ?? [])),
            'natural_description' => $raw['natural_description'] ?? null,
            'collar' => $raw['collar'] ?? 'Unknown',
            'collar_color' => blank($collarColor) || $collarColor === 'none' ? null : $collarColor,
            'collar_description' => blank($collarDescription) ? null : $collarDescription,
            'analyzed_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function collectPhotoPaths(Pet $pet): array
    {
        $paths = [];

        // Media Library first
        $mediaItems = $pet->publicPhotos();
        foreach ($mediaItems as $media) {
            $path = $media->getPath();
            if (file_exists($path)) {
                $paths[] = $path;
            }
        }

        // Legacy fallback via post model
        if (empty($paths)) {
            $postModel = $pet->getPostModel();
            if ($postModel && method_exists($postModel, 'getPictureFile')) {
                $legacyPath = $postModel->getPictureFile();
                if ($legacyPath && file_exists($legacyPath)) {
                    $paths[] = $legacyPath;
                }
            }
        }

        return array_slice($paths, 0, $this->maxPhotos());
    }

    /**
     * @return array<int, string>
     */
    public function collectPhotoPathsForQuickSightseeing(QuickSightseeing $quickSightseeing): array
    {
        $paths = [];

        // Media Library first
        $mediaItems = $quickSightseeing->getMedia('photos');
        foreach ($mediaItems as $media) {
            $path = $media->getPath();
            if (file_exists($path)) {
                $paths[] = $path;
            }
        }

        // Legacy fallback via form submission event_id
        if (empty($paths) && $quickSightseeing->formSubmission) {
            $eventId = $quickSightseeing->formSubmission->event_id;
            $legacyDir = storage_path("app/public/uploads/{$eventId}");

            if (is_dir($legacyDir)) {
                $files = glob($legacyDir.'/*.{jpg,jpeg,png}', GLOB_BRACE);
                if (! empty($files)) {
                    foreach ($files as $file) {
                        $paths[] = $file;
                    }
                }
            }
        }

        return array_slice($paths, 0, $this->maxPhotos());
    }

    private function buildNotes(Pet $pet): string
    {
        $parts = array_filter([
            $pet->species ? 'Especie: '.$pet->species : null,
            $pet->breed ? 'Raza: '.$pet->breed : null,
            $pet->gender ? 'Sexo: '.$pet->getGenderText() : null,
            $pet->size ? 'Tamaño: '.$pet->size : null,
            $pet->description ? 'Descripción: '.$pet->description : null,
        ]);

        return implode('. ', $parts);
    }

    private function buildNotesForQuickSightseeing(QuickSightseeing $quickSightseeing): string
    {
        $parts = array_filter([
            $quickSightseeing->species ? 'Especie: '.$quickSightseeing->species : null,
            $quickSightseeing->gender ? 'Sexo: '.$quickSightseeing->gender : null,
            $quickSightseeing->description ? 'Descripción: '.$quickSightseeing->description : null,
        ]);

        return implode('. ', $parts);
    }

    private function maxPhotos(): int
    {
        return max(1, (int) config('biz.huellar.max_photos', 4));
    }
}
