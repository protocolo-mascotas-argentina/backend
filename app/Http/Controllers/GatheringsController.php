<?php

namespace App\Http\Controllers;

use App\Enums\InstagramCollaboratorStatus;
use App\Http\Requests\StoreGatheringRequest;
use App\Http\Requests\UpdateGatheringRequest;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Utils\Enums\PostStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GatheringsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        $this->middleware('auth')->except(['index', 'show']);
        $this->middleware('verified')->except(['index', 'show']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->seoManager->apply('Agrupaciones de Rescate Animal | Misión Mascota', null, 'Descubrí agrupaciones y grupos locales que trabajan en el rescate y cuidado de mascotas perdidas en Argentina.');

        $query = Gathering::with(['users', 'creator'])
            ->withCount(['instagramCollaborations as instagram_accepted_count' => fn ($collaborations) => $collaborations->where('status', InstagramCollaboratorStatus::Accepted)])
            ->active()
            ->latest();

        // Filter by user's gatherings
        if (request()->has('mine') && request('mine') == '1' && auth()->check()) {
            $query->whereHas('users', function ($q) {
                $q->where('users.id', auth()->id());
            });
        }

        // Filter by zone
        if (request()->has('zone') && request('zone')) {
            $query->byZone(request('zone'));
        }

        // Filter by verified
        if (request()->has('verified') && request('verified') == '1') {
            $query->verified();
        }

        // Search by name
        if (request()->has('search') && request('search')) {
            $query->where('name', 'like', '%'.request('search').'%');
        }

        $gatherings = $query->paginate(24);

        // Return JSON for API requests
        if (request()->wantsJson() || request()->has('format') && request('format') === 'json') {
            return response()->json($gatherings);
        }

        // Get unique zones for filter dropdown
        $zones = Gathering::active()
            ->whereNotNull('zone')
            ->distinct()
            ->pluck('zone')
            ->sort()
            ->values();

        return view('gatherings.index', compact('gatherings', 'zones'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->seoManager->apply('Crear Agrupación | Misión Mascota');

        return view('gatherings.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGatheringRequest $request): RedirectResponse
    {
        $gathering = Gathering::create([
            'name' => $request->name,
            'description' => $request->description,
            'zone' => $request->zone,
            'email' => $request->email,
            'whatsapp' => $request->whatsapp,
            'facebook_url' => $request->facebook_url,
            'instagram_url' => $request->instagram_url,
            'website' => $request->website,
            'created_by' => auth()->id(),
        ]);

        // Add creator as admin
        $gathering->users()->attach(auth()->id(), ['role' => 'admin']);

        // Handle avatar upload with optimization
        if ($request->hasFile('avatar')) {
            $gathering
                ->addMediaFromRequest('avatar')
                ->usingFileName(uniqid('avatar_').'.jpg')
                ->toMediaCollection('avatar');
        }

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->log('creó una agrupación');

        return redirect()
            ->route('gatherings.show', $gathering)
            ->with('success', 'Agrupación creada exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Gathering $gathering): View
    {
        $gathering->load(['users', 'creator', 'admins', 'activeLostPets.petable', 'activeLostPets.location', 'activeFoundPets.petable', 'activeFoundPets.location']);
        $gathering->loadCount(['instagramCollaborations as instagram_accepted_count' => fn ($collaborations) => $collaborations->where('status', InstagramCollaboratorStatus::Accepted)]);

        $this->seoManager->apply(
            $gathering->name.' | Agrupaciones | Misión Mascota',
            null,
            $gathering->description ? substr($gathering->description, 0, 155) : 'Agrupación de rescate animal en '.$gathering->zone
        );

        $isAdmin = auth()->check() && $gathering->isAdmin(auth()->user());
        $isMember = auth()->check() && $gathering->isMember(auth()->user());

        // Log activity
        if (auth()->check()) {
            activity()
                ->performedOn($gathering)
                ->causedBy(auth()->user())
                ->log('visitó la página de agrupación');
        }

        return view('gatherings.show', compact('gathering', 'isAdmin', 'isMember'));
    }

    /**
     * Show available lost pets that the gathering can help with.
     */
    public function availableLostPets(Gathering $gathering): View
    {
        $this->authorize('manageGathering', $gathering);

        $posts = LostPet::with(['petable', 'location', 'contact'])
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotIn('id', $gathering->lostPets()->pluck('lost_pet_id'))
            ->latest('created_at')
            ->paginate(12);

        return view('gatherings.available-lost-pets', [
            'gathering' => $gathering,
            'posts' => $posts,
            'isFoundList' => false,
        ]);
    }

    /**
     * Show available found pets the gathering can help get back home.
     */
    public function availableFoundPets(Gathering $gathering): View
    {
        $this->authorize('manageGathering', $gathering);

        $posts = FoundPet::with(['petable', 'location', 'contact'])
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotIn('id', $gathering->foundPets()->pluck('found_pet_id'))
            ->latest('created_at')
            ->paginate(12);

        return view('gatherings.available-lost-pets', [
            'gathering' => $gathering,
            'posts' => $posts,
            'isFoundList' => true,
        ]);
    }

    /**
     * Show the admin dashboard for the gathering.
     */
    public function dashboard(Gathering $gathering): View
    {
        $this->authorize('manageGathering', $gathering);

        $this->seoManager->apply('Panel de Administración - '.$gathering->name.' | Misión Mascota');

        // Get all lost pets assigned to this gathering with eager loading
        $assignedPets = $gathering->lostPets()
            ->with(['petable', 'location', 'contact', 'user'])
            ->withPivot(['status', 'notes', 'assigned_at', 'assigned_by'])
            ->latest('gathering_lost_pet.assigned_at')
            ->paginate(12, pageName: 'lost_page');

        $assignedFoundPets = $gathering->foundPets()
            ->with(['petable', 'location', 'contact', 'user'])
            ->latest('found_pet_gathering.assigned_at')
            ->paginate(12, pageName: 'found_page');

        $casesWithStatus = function (?string $status) use ($gathering): int {
            $lostCases = $gathering->lostPets();
            $foundCases = $gathering->foundPets();

            if ($status !== null) {
                $lostCases->wherePivot('status', $status);
                $foundCases->wherePivot('status', $status);
            }

            return $lostCases->count() + $foundCases->count();
        };

        $stats = [
            'total_cases' => $casesWithStatus(null),
            'active_cases' => $casesWithStatus('active'),
            'completed_cases' => $casesWithStatus('completed'),
            'withdrawn_cases' => $casesWithStatus('withdrawn'),
            'total_members' => $gathering->users()->count(),
            'total_admins' => $gathering->admins()->count(),
        ];

        return view('gatherings.dashboard', compact('gathering', 'assignedPets', 'assignedFoundPets', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Gathering $gathering): View
    {
        $this->authorize('update', $gathering);

        $this->seoManager->apply('Editar '.$gathering->name.' | Misión Mascota');

        return view('gatherings.edit', compact('gathering'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGatheringRequest $request, Gathering $gathering): RedirectResponse
    {
        $gathering->update([
            'name' => $request->name,
            'description' => $request->description,
            'zone' => $request->zone,
            'email' => $request->email,
            'whatsapp' => $request->whatsapp,
            'facebook_url' => $request->facebook_url,
            'instagram_url' => $request->instagram_url,
            'website' => $request->website,
        ]);

        // Handle avatar upload with optimization
        if ($request->hasFile('avatar')) {
            $gathering->clearMediaCollection('avatar');
            $gathering
                ->addMediaFromRequest('avatar')
                ->usingFileName(uniqid('avatar_').'.jpg')
                ->toMediaCollection('avatar');
        }

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->log('actualizó la agrupación');

        return redirect()
            ->route('gatherings.show', $gathering)
            ->with('success', 'Agrupación actualizada exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Gathering $gathering): RedirectResponse
    {
        $this->authorize('delete', $gathering);

        // Log activity before deleting
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->log('eliminó la agrupación');

        $gathering->delete();

        return redirect()
            ->route('gatherings.index')
            ->with('success', 'Agrupación eliminada exitosamente.');
    }
}
