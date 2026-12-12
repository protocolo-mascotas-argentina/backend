<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateThumbnail;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

class PetPictureController extends Controller
{
    public function rotate(Pet $pet, GenerateThumbnail $thumbnailGenerator)
    {
        $postModel = $pet->getPostModel();
        $eventId = $postModel->token;
        $dirPath = 'public/uploads/'.$eventId;

        // Get files in directory, excluding thumb and optimized
        $files = Storage::files($dirPath);
        $jpgFiles = array_filter($files, function ($file) {
            $filename = strtolower(basename($file));

            return substr($filename, -4) === '.jpg'
                && $filename !== 'thumb.jpg'
                && $filename !== 'optimized.jpg';
        });

        if (empty($jpgFiles)) {
            return redirect()->back()->withErrors(['error' => 'No source picture found to rotate']);
        }

        // Get the first (original) JPG file
        $originalFile = reset($jpgFiles);

        if (! Storage::exists($originalFile)) {
            return redirect()->back()->withErrors(['error' => 'Picture not found']);
        }

        // Get the image content
        $imageContent = Storage::get($originalFile);

        // Use Intervention Image to rotate the image
        $image = Image::decode($imageContent);
        $image->rotate(-90);

        // Save the rotated image back to the original file
        Storage::put($originalFile, (string) $image->encode(new JpegEncoder));

        // Regenerate thumbnail and optimized versions
        $thumbnailGenerated = $thumbnailGenerator->execute($dirPath);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('corrigió la orientación de la foto');

        logger()->info("Rotated picture: PET_ID='{$pet->id}' EVENT_ID='{$eventId}'");

        if (! $thumbnailGenerated) {
            return redirect()->back()->withErrors(['error' => 'Picture rotated, but thumbnail regeneration failed.']);
        }

        return redirect()->back()->with('success', 'Picture rotated and thumbnail regenerated successfully!');
    }
}
