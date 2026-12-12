<?php

namespace App\Http\Controllers;

use App\Models\LocalNetworkInvite;
use App\Services\LocalNetwork\JoinNetwork;
use App\Utils\Enums\LocalNetworkInviteStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalNetworkInviteController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invite = $this->resolveInvite($token);

        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return view('local-network.invite', [
            'invite' => $invite,
            'network' => $invite->localNetwork,
        ]);
    }

    public function accept(Request $request, string $token, JoinNetwork $joiner): RedirectResponse
    {
        $invite = $this->resolveInvite($token);

        if (! $invite->isPending()) {
            return redirect()
                ->to($invite->signedUrl())
                ->with('error', 'Esta invitación ya no está disponible.');
        }

        $network = $invite->localNetwork;

        $joiner->handle($network, $request->user());

        $invite->update([
            'status' => LocalNetworkInviteStatus::Accepted,
            'user_id' => $request->user()->id,
            'accepted_at' => now(),
        ]);

        return redirect()
            ->route('local-network.show', $network)
            ->with('local_network_joined', true)
            ->with('success', '¡Te uniste a la Red Local! Acá tenés tu primera misión.');
    }

    public function decline(string $token): RedirectResponse
    {
        $invite = $this->resolveInvite($token);

        if ($invite->isPending()) {
            $invite->update(['status' => LocalNetworkInviteStatus::Declined]);
        }

        return redirect()
            ->to($invite->signedUrl())
            ->with('success', 'Gracias por avisarnos. No te sumaremos a esta Red Local.');
    }

    /**
     * "No me inviten más": reached from any invitation email, signed so nobody
     * can opt someone else out. Blocks every future invite to that address.
     */
    public function optOut(string $token): View
    {
        $invite = $this->resolveInvite($token);

        $invite->update(['status' => LocalNetworkInviteStatus::OptedOut]);
        $invite->user?->forceFill(['local_network_invites_opted_out_at' => now()])->save();

        return view('local-network.opted-out', ['network' => $invite->localNetwork]);
    }

    protected function resolveInvite(string $token): LocalNetworkInvite
    {
        return LocalNetworkInvite::query()
            ->with('localNetwork')
            ->where('token', $token)
            ->firstOrFail();
    }
}
