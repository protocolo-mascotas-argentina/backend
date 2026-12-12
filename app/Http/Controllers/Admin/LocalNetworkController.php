<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocalNetworkFromCaseRequest;
use App\Http\Requests\Admin\StoreLocalNetworkInvitesRequest;
use App\Http\Requests\Admin\StoreLocalNetworkRequest;
use App\Models\LocalNetwork;
use App\Models\Pet;
use App\Services\LocalNetwork\FindNetworkCandidates;
use App\Services\LocalNetwork\NetworkHealth;
use App\Services\LocalNetwork\NetworkSeedException;
use App\Services\LocalNetwork\ResolveNetworkSeed;
use App\Services\LocalNetwork\SeedNetworkFromCase;
use App\Services\LocalNetwork\SendNetworkInvites;
use App\Services\LocalNetwork\SuggestNetworkParticipants;
use App\Utils\Enums\LocalNetworkOrigin;
use App\Utils\Enums\LocalNetworkStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalNetworkController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:manage local networks']);
    }

    public function index(): View
    {
        $networks = LocalNetwork::query()
            ->with('creator')
            ->withCount(['members', 'invites'])
            ->latest()
            ->paginate(30);

        return view('admin.local-networks.index', compact('networks'));
    }

    public function create(): View
    {
        return view('admin.local-networks.create', [
            'mapApiKey' => config('services.google.apikey-js') ?: config('services.google.apikey'),
        ]);
    }

    public function store(StoreLocalNetworkRequest $request): RedirectResponse
    {
        $network = LocalNetwork::query()->create([
            ...$request->validated(),
            'status' => LocalNetworkStatus::Forming,
            'created_by' => $request->user()->id,
        ]);

        activity()
            ->performedOn($network)
            ->causedBy($request->user())
            ->log('creó una Red Local');

        return redirect()
            ->route('admin.local-networks.show', $network)
            ->with('success', 'Red Local creada. Ahora podés invitar integrantes.');
    }

    public function show(LocalNetwork $localNetwork, SuggestNetworkParticipants $suggester, NetworkHealth $health): View
    {
        $localNetwork->load([
            'creator',
            'zone',
            'members.user',
            'cases.pet',
            'missions' => fn ($query) => $query->withCount('checkins')->latest(),
            'invites' => fn ($query) => $query->latest(),
        ]);

        return view('admin.local-networks.show', [
            'network' => $localNetwork,
            'suggestions' => $suggester->forNetwork($localNetwork),
            'health' => $health->handle($localNetwork),
        ]);
    }

    public function storeFromCase(
        StoreLocalNetworkFromCaseRequest $request,
        ResolveNetworkSeed $resolver,
        SeedNetworkFromCase $seeder,
    ): RedirectResponse {
        $pet = Pet::query()->whereReference($request->input('mmn'))->first();

        if ($pet === null) {
            return back()->withInput()->withErrors(['mmn' => 'No encontramos un caso con ese código.']);
        }

        try {
            $network = $seeder->handle($resolver->handle($pet), $request->user(), LocalNetworkOrigin::Admin);
        } catch (NetworkSeedException $exception) {
            return back()->withInput()->withErrors(['mmn' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.local-networks.show', $network)
            ->with('success', $network->wasRecentlyCreated
                ? 'Red Local creada desde el caso. Revisá los sugeridos e invitalos.'
                : 'El caso ya estaba dentro de una red abierta: lo sumamos a esa red.');
    }

    public function approve(Request $request, LocalNetwork $localNetwork): RedirectResponse
    {
        return $this->transition($request, $localNetwork, LocalNetworkStatus::Active, 'aprobó una Red Local', 'Red Local aprobada.');
    }

    public function close(Request $request, LocalNetwork $localNetwork): RedirectResponse
    {
        return $this->transition($request, $localNetwork, LocalNetworkStatus::Closed, 'cerró una Red Local', 'Red Local cerrada.');
    }

    private function transition(Request $request, LocalNetwork $network, LocalNetworkStatus $status, string $log, string $message): RedirectResponse
    {
        $network->update(['status' => $status]);

        activity()
            ->performedOn($network)
            ->causedBy($request->user())
            ->log($log);

        return back()->with('success', $message);
    }

    public function candidates(Request $request, FindNetworkCandidates $finder): JsonResponse
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'radius_km' => 'required|integer|min:1|max:100',
        ]);

        $candidates = $finder->handle(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (int) $validated['radius_km'],
        );

        return response()->json(['candidates' => $candidates]);
    }

    public function storeInvites(
        StoreLocalNetworkInvitesRequest $request,
        LocalNetwork $localNetwork,
        SendNetworkInvites $sender,
    ): RedirectResponse {
        $sent = $sender->handle(
            $localNetwork,
            $request->input('user_ids', []),
            $request->input('emails', []),
            $request->user(),
        );

        activity()
            ->performedOn($localNetwork)
            ->causedBy($request->user())
            ->withProperties(['sent' => $sent])
            ->log('envió invitaciones a una Red Local');

        return back()->with('success', "Se enviaron {$sent} invitación(es).");
    }
}
