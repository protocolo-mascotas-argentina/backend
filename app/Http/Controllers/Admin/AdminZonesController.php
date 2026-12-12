<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreZoneRequest;
use App\Http\Requests\Admin\UpdateZoneRequest;
use App\Models\Zone;
use App\Services\Sponsors\SponsorCache;
use App\Utils\Enums\ZoneType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Canonical zones are the inventory sponsorship is sold against. Creating one
 * also changes how reports resolve, so only the zones actually in use should
 * exist: a report falls back to its city when its neighbourhood has no zone.
 */
class AdminZonesController extends Controller
{
    public function __construct(private SponsorCache $cache) {}

    public function index(): View
    {
        $this->authorize('viewAny', Zone::class);

        return view('admin.zones.index', [
            'zones' => Zone::query()
                ->with('parent')
                ->withCount('contractZones')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Zone::class);

        return view('admin.zones.create', [
            'zone' => new Zone(['is_active' => true]),
            'types' => ZoneType::cases(),
            'parents' => Zone::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreZoneRequest $request): RedirectResponse
    {
        Zone::create($request->validated());

        $this->cache->flush();

        return redirect()
            ->route('admin.zones.index')
            ->with('success', __('sponsors.flash.zone_created'));
    }

    public function edit(Zone $zone): View
    {
        $this->authorize('update', $zone);

        return view('admin.zones.edit', [
            'zone' => $zone,
            'types' => ZoneType::cases(),
            'parents' => Zone::query()->whereKeyNot($zone->getKey())->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateZoneRequest $request, Zone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        $this->cache->flush();

        return redirect()
            ->route('admin.zones.index')
            ->with('success', __('sponsors.flash.zone_updated'));
    }
}
