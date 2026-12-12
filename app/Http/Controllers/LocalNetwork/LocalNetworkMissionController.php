<?php

namespace App\Http\Controllers\LocalNetwork;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocalNetwork\CheckinMissionRequest;
use App\Models\LocalNetworkMission;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class LocalNetworkMissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * "Lo hice": one tap, optionally with a short note. Only active members of
     * the mission's network can check in, once per mission.
     */
    public function checkin(CheckinMissionRequest $request, LocalNetworkMission $mission): RedirectResponse
    {
        $network = $mission->localNetwork;
        $member = $network->memberFor($request->user());

        abort_unless($member !== null && $member->isActive(), Response::HTTP_FORBIDDEN);

        if (! $mission->isOpen()) {
            return back()->with('error', 'Esta misión ya está cerrada.');
        }

        $checkin = $mission->checkins()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['note' => $request->input('note')],
        );

        if ($checkin->wasRecentlyCreated) {
            activity()
                ->performedOn($mission)
                ->causedBy($request->user())
                ->log('completó una misión de Red Local');
        }

        return redirect()
            ->route('local-network.show', $network)
            ->with('success', '¡Gracias! Cada ayuda cuenta.');
    }
}
