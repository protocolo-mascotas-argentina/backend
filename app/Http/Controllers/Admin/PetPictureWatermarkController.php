<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateThumbnail;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Support\Facades\Storage;

class PetPictureWatermarkController extends Controller
{
    public function store(Pet $pet, GenerateThumbnail $thumbnailGenerator)
    {
        $postModel = $pet->getPostModel();

        $eventId = $postModel->token;

        // Get the pet picture path
        $picturePath = str_replace(asset('storage/'), 'public/', $postModel->getPictureURL());

        if (! Storage::exists($picturePath)) {
            return redirect()->back()->withErrors(['error' => 'Picture not found']);
        }

        $dirPath = 'public/uploads/'.$eventId;

        $thumbnailGenerated = $thumbnailGenerator->execute($dirPath);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('aplicó marca de agua en foto');

        logger()->info("Watermarked picture: PET_ID='{$pet->id}' PATH='{$picturePath}'");

        if (! $thumbnailGenerated) {
            return redirect()->back()->withErrors(['error' => 'Picture watermark applied, but thumbnail regeneration failed.']);
        }

        return redirect()->back()->with('success', 'Watermarked thumbnail regenerated successfully!');
    }
}
