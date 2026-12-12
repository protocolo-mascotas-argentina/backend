<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use Barryvdh\DomPDF\Facade\Pdf;

class PetPDFController extends Controller
{
    public function generatePDF(Pet $pet)
    {
        $pet->load(['lostPet', 'foundPet', 'seenPet']);

        $title = $pet->getPostModel()?->getPostTitle();
        $image = $pet->getPostModel()?->getThumbnailURL();
        $tags = $pet->publicTagNames();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('descargó folleto imprimible');

        $pdf = Pdf::loadView('pets.pdf', compact('pet', 'title', 'image', 'tags'));

        return $pdf->download("mision-mascota-folleto-mmn-{$pet->id}.pdf");
    }

    public function preview(Pet $pet)
    {
        $pet->load(['lostPet', 'foundPet', 'seenPet']);

        $title = $pet->getPostModel()?->getPostTitle();
        $image = $pet->getPostModel()?->getThumbnailURL();
        $tags = $pet->publicTagNames();
        $expiresAt = $pet->getPostModel()?->expires_at;

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('previsualizó folleto imprimible');

        return view('pets.pdf', compact('pet', 'title', 'image', 'tags', 'expiresAt'));
    }
}
