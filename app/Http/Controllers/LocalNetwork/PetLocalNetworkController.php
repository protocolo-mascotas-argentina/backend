<?php

namespace App\Http\Controllers\LocalNetwork;

use App\Enums\PetPostAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocalNetwork\StorePetLocalNetworkRequest;
use App\Models\Pet;
use App\Models\User;
use App\Services\LocalNetwork\NetworkSeedException;
use App\Services\LocalNetwork\ResolveNetworkSeed;
use App\Services\LocalNetwork\SeedNetworkFromCase;
use App\Services\LocalNetwork\SendNetworkInvites;
use App\Services\LocalNetwork\SuggestNetworkParticipants;
use App\Utils\Enums\LocalNetworkOrigin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Armá una red para buscar a {mascota}": the owner of a lost or found case
 * starts (or joins) the Red Local of its zone. The owner only ever sees first
 * names and neighborhoods; the invitations go out from the platform.
 */
class PetLocalNetworkController extends Controller
{
    public function __construct(
        private ResolveNetworkSeed $resolver,
        private SuggestNetworkParticipants $suggester,
    ) {
        $this->middleware('auth');
    }

    public function show(Request $request, Pet $pet): View
    {
        $this->authorizeOwner($request->user(), $pet);

        try {
            $seed = $this->resolver->handle($pet);
        } catch (NetworkSeedException $exception) {
            return view('local-network.from-case', ['pet' => $pet, 'seed' => null, 'error' => $exception->getMessage()]);
        }

        $suggestions = $seed->coveringNetwork !== null
            ? $this->suggester->forNetwork($seed->coveringNetwork, $request->user()->id)
            : $this->suggester->handle($seed->lat, $seed->lng, $seed->radiusKm, null, $request->user()->id);

        return view('local-network.from-case', [
            'pet' => $pet,
            'seed' => $seed,
            'error' => null,
            'helpers' => $suggestions['helpers'],
            'beneficiaries' => $suggestions['beneficiaries'],
            'membership' => $seed->coveringNetwork?->memberFor($request->user()),
        ]);
    }

    public function store(
        StorePetLocalNetworkRequest $request,
        Pet $pet,
        SeedNetworkFromCase $seeder,
        SendNetworkInvites $sender,
    ): RedirectResponse {
        $user = $request->user();
        $this->authorizeOwner($user, $pet);

        try {
            $seed = $this->resolver->handle($pet);
        } catch (NetworkSeedException $exception) {
            return redirect()->route('pet.local-network.show', $pet)->with('error', $exception->getMessage());
        }

        $network = $seeder->handle($seed, $user, LocalNetworkOrigin::Owner);

        $suggestions = $this->suggester->forNetwork($network, $user->id);
        $allowed = $suggestions['helpers']->merge($suggestions['beneficiaries'])->pluck('user_id');
        $selected = $allowed->intersect(array_map('intval', $request->input('user_ids', [])))->values()->all();

        $sent = empty($selected) ? 0 : $sender->handle($network, $selected, [], $user);

        return redirect()
            ->route('local-network.show', $network)
            ->with('local_network_joined', true)
            ->with('success', $sent > 0
                ? "¡Listo! La red ya está en marcha e invitamos a {$sent} vecino(s). Compartí tu link para sumar más."
                : '¡Listo! La red ya está en marcha. Compartí tu link para sumar vecinos.');
    }

    private function authorizeOwner(User $user, Pet $pet): void
    {
        $post = $pet->lostPet ?? $pet->foundPet;

        abort_unless($post !== null && $user->can(PetPostAbility::Manage, $post), Response::HTTP_FORBIDDEN);
    }
}
