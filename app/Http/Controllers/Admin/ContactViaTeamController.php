<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The team holding a post's contact details, on the family's request: matches
 * stop seeing them and are sent to the inbox instead. Pressing again lifts it.
 */
class ContactViaTeamController extends Controller
{
    public function toggle(Request $request, Pet $pet): RedirectResponse
    {
        $post = $pet->getPostModel();

        abort_unless($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet, 404);

        $holding = $post->contact_via_team_at === null;

        $post->forceFill(['contact_via_team_at' => $holding ? now() : null])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log($holding
                ? 'reservó los datos de contacto para el equipo'
                : 'volvió a mostrar los datos de contacto a las coincidencias');

        return back()->with('success', $holding
            ? 'Las coincidencias ya no ven los datos de contacto de este aviso.'
            : 'Las coincidencias vuelven a ver los datos de contacto de este aviso.');
    }
}
