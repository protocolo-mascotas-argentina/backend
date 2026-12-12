<?php

namespace App\Http\Controllers;

use App\Actions\GenerateInstagramStory;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\PngEncoder;

class InstagramStoryDownloadController extends Controller
{
    /**
     * Download Instagram Story image directly as PNG.
     */
    public function __invoke(Pet $pet, Request $request, GenerateInstagramStory $generator): Response
    {
        $pet->load(['lostPet', 'foundPet', 'seenPet']);

        $post = $pet->getPostModel();

        if (! $post) {
            abort(404, 'Esta mascota no tiene una publicación asociada.');
        }

        if (auth()->check()) {
            activity()
                ->causedBy(auth()->user())
                ->performedOn($pet)
                ->withProperties(['type' => 'download', 'format' => 'instagram-story'])
                ->log('descargó la imagen de Instagram Story (server-side)');
        }

        try {
            $image = $generator->execute($pet);

            $imageData = (string) $image->encode(new PngEncoder);

            $filename = $this->generateFilename($pet, $post);

            return response($imageData, 200)
                ->header('Content-Type', 'image/png')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
                ->header('Cache-Control', 'public, max-age=3600');
        } catch (Exception $e) {
            logger()->error('Instagram Story generation failed', [
                'pet_id' => $pet->id,
                'error' => $e->getMessage(),
            ]);

            abort(500, 'No se pudo generar la imagen. Intentá nuevamente.');
        }
    }

    /**
     * Generate appropriate filename.
     */
    protected function generateFilename(Pet $pet, $post): string
    {
        $type = match (get_class($post)) {
            LostPet::class => 'perdido',
            FoundPet::class => 'encontrado',
            SeenPet::class => 'avistado',
            default => 'mascota',
        };

        $safeName = Str::slug($pet->name);

        return "instagram-story-{$type}-{$safeName}-mmn-{$pet->id}.png";
    }
}
