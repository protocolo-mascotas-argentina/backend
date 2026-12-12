<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReunionVisibilityRequest;
use App\Services\Reunions\ReunionWall;
use Illuminate\Http\RedirectResponse;

class ReunionVisibilityController extends Controller
{
    public function update(ReunionVisibilityRequest $request, ReunionWall $wall): RedirectResponse
    {
        $subject = $request->subject();
        $hidden = $request->boolean('hidden');

        $subject->update(['reunions_wall_hidden_at' => $hidden ? now() : null]);

        $wall->refresh();

        activity()
            ->causedBy($request->user())
            ->performedOn($subject)
            ->withProperties(['type' => 'info'])
            ->log($hidden ? 'ocultó un reencuentro del muro' : 'volvió a mostrar un reencuentro en el muro');

        return back()->with('reunions_wall', $hidden
            ? 'Listo, el reencuentro ya no aparece en el muro de reencuentros.'
            : 'Listo, el reencuentro vuelve a aparecer en el muro de reencuentros.');
    }
}
