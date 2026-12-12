<?php

namespace App\Http\Controllers;

use App\Models\LocalNetwork;
use App\Models\Pet;
use App\Services\LocalNetwork\NetworkMemberCases;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicLocalNetworkController extends Controller
{
    public function index(): View
    {
        $networks = LocalNetwork::query()
            ->where('status', LocalNetworkStatus::Active)
            ->withCount(['members' => fn ($query) => $query->where('status', 'active')])
            ->latest()
            ->paginate(12);

        return view('local-network.index', compact('networks'));
    }

    /**
     * Forming networks are reachable by link (their invitations are already
     * out) but stay out of the directory and of search engines.
     */
    public function show(Request $request, LocalNetwork $localNetwork, NetworkMemberCases $memberCases): View
    {
        abort_unless($localNetwork->isJoinable(), Response::HTTP_NOT_FOUND);

        $membership = $localNetwork->memberFor($request->user());
        $missions = collect();

        if ($membership !== null) {
            $missions = $localNetwork->missions()
                ->open()
                ->with('pet')
                ->withCount('checkins')
                ->withExists(['checkins as done_by_viewer' => fn ($query) => $query->where('user_id', $request->user()->id)])
                ->oldest()
                ->get();
        }

        return view('local-network.show', [
            'network' => $localNetwork,
            'cases' => $memberCases->handle($localNetwork)
                ->merge($this->networkCases($localNetwork))
                ->unique('mmn')
                ->values(),
            'membership' => $membership,
            'missions' => $missions,
            'firstMission' => $missions->firstWhere('done_by_viewer', false),
            'justJoined' => (bool) $request->session()->get('local_network_joined'),
            'mapApiKey' => config('services.google.apikey-js') ?: config('services.google.apikey'),
        ]);
    }

    /**
     * Cases the network took on, shown with the same public fields as members' cases.
     *
     * @return Collection<int, array{mmn: int, name: ?string, type: string, url: string}>
     */
    private function networkCases(LocalNetwork $network): Collection
    {
        return $network->pets()
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->get()
            ->filter(fn (Pet $pet): bool => $pet->getCasePost()?->status === PostStatus::ACTIVE->value)
            ->map(fn (Pet $pet): array => [
                'mmn' => $pet->id,
                'name' => $pet->name,
                'type' => $pet->lostPet ? 'lost' : ($pet->foundPet ? 'found' : 'seen'),
                'url' => route('pet.profile', $pet),
            ])
            ->values();
    }
}
