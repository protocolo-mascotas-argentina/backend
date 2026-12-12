<?php

namespace App\Http\Controllers;

use App\Models\FoundPet;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Every external link on a case goes through here first. The visitor is told
 * the real destination host and platform before leaving, and we get a click
 * count per link without any third-party tracker.
 */
class OutboundLinkController extends Controller
{
    public function __invoke(Request $request, Link $link): View
    {
        $link->load('linkable');

        if (! $link->isPublished()) {
            abort_unless(
                $request->user()?->can('viewUnverified', $link) ?? false,
                404
            );
        }

        $link->registerClick();

        $post = $link->linkable;
        $pet = $post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet
            ? $post->petable
            : null;

        return view('links.out', [
            'link' => $link,
            'pet' => $pet,
            'destination' => $link->destinationHost(),
            'isPublished' => $link->isPublished(),
        ]);
    }
}
