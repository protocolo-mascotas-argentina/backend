<?php

namespace App\Http\Controllers;

use App\Enums\InstagramCollaboratorStatus;
use App\Http\Requests\UpdateGatheringInstagramRequest;
use App\Models\Gathering;
use App\Services\Instagram\InstagramCollaborators;
use App\Services\Instagram\InstagramPublisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A gathering's admins (or staff, after agreeing it with them) opt in to be
 * invited as collaborators on the cases we post on Instagram, name their
 * account and the area they cover, and switch the invitations back on after
 * a pause. Every rule about who is invited lives in {@see InstagramCollaborators}.
 */
class GatheringInstagramController extends Controller
{
    public function edit(Gathering $gathering, InstagramCollaborators $collaborators): View
    {
        return view('gatherings.instagram', [
            'gathering' => $gathering,
            'mapsKey' => config('services.google.apikey-js'),
            'radii' => Gathering::INSTAGRAM_RADII_KM,
            'pausedForInvalidAccount' => $gathering->instagram_pause_reason === InstagramCollaborators::PAUSE_INVALID_ACCOUNT,
            'acceptRate' => (int) round($collaborators->acceptRate($gathering) * 100),
            'accepted' => $gathering->instagramCollaborations()->where('status', InstagramCollaboratorStatus::Accepted)->count(),
            'invitations' => $gathering->instagramCollaborations()->with('instagramPost.pet')->whereNotIn('status', [InstagramCollaboratorStatus::Planned, InstagramCollaboratorStatus::Cancelled])->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(UpdateGatheringInstagramRequest $request, Gathering $gathering, InstagramPublisher $publisher): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        $handle = $request->validated('instagram_handle');
        $handleChanged = $handle !== $gathering->instagram_handle;

        $gathering->fill([
            'instagram_handle' => $handle,
            'instagram_center_lat' => $request->validated('center_lat'),
            'instagram_center_lng' => $request->validated('center_lng'),
            'instagram_radius_km' => $request->validated('radius_km'),
        ]);

        if ($enabled && $gathering->instagram_collab_opted_in_at === null) {
            $gathering->forceFill(['instagram_collab_opted_in_at' => now(), 'instagram_collab_opted_in_by' => $request->user()->id]);
        } elseif (! $enabled) {
            $gathering->forceFill(['instagram_collab_opted_in_at' => null, 'instagram_collab_opted_in_by' => null]);
        }

        if ($handle !== null && ($handleChanged || $gathering->instagram_handle_checked_at === null)) {
            $gathering->forceFill([
                'instagram_handle_checked_at' => now(),
                'instagram_handle_found' => $publisher->accountExists($handle),
            ]);
        }

        if ($handleChanged && $gathering->instagram_pause_reason === InstagramCollaborators::PAUSE_INVALID_ACCOUNT) {
            $gathering->forceFill(['instagram_paused_at' => null, 'instagram_pause_reason' => null]);
        }

        $gathering->save();

        activity()
            ->performedOn($gathering)
            ->causedBy($request->user())
            ->withProperties(['enabled' => $enabled, 'handle' => $handle, 'radius_km' => $gathering->instagram_radius_km])
            ->log($enabled ? 'Configuró la colaboración en Instagram de la agrupación' : 'Desactivó la colaboración en Instagram de la agrupación');

        return redirect()
            ->route('gatherings.instagram.edit', $gathering)
            ->with('success', $enabled ? 'Listo: les vamos a avisar cuando haya casos de su zona para compartir.' : 'No les vamos a mandar más invitaciones.');
    }

    public function resume(Request $request, Gathering $gathering, InstagramCollaborators $collaborators): RedirectResponse
    {
        $collaborators->resume($gathering);

        activity()
            ->performedOn($gathering)
            ->causedBy($request->user())
            ->log('Reactivó las invitaciones de Instagram de la agrupación');

        return redirect()
            ->route('gatherings.instagram.edit', $gathering)
            ->with('success', 'Volvimos a activar las invitaciones.');
    }
}
