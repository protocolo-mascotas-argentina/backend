<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSearchWalksOptinRequest;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's say on being counted in for the caminatas solidarias of their
 * zone, for posts published before the form asked, or a change of mind.
 */
class SearchWalksOptinController extends Controller
{
    public function update(Pet $pet, UpdateSearchWalksOptinRequest $request): RedirectResponse
    {
        $post = $request->casePost();
        $optedIn = $request->boolean('opted_in');

        if ($optedIn !== $post->wantsSearchWalks()) {
            $post->update(['search_walks_opted_in_at' => $optedIn ? now() : null]);

            activity()
                ->causedBy($request->user())
                ->performedOn($post)
                ->withProperties(['type' => 'info', 'opted_in' => $optedIn])
                ->log($optedIn ? 'se sumó a las caminatas solidarias' : 'dejó las caminatas solidarias');
        }

        return back()->with('search_walks', $optedIn
            ? "Listo, te tenemos en cuenta para las caminatas de tu zona con {$pet->name}. El equipo te va a contactar para coordinar."
            : 'Listo, ya no te contamos para las caminatas solidarias.');
    }
}
