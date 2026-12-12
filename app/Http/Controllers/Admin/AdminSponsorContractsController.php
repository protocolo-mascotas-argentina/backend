<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSponsorContractRequest;
use App\Http\Requests\Admin\UpdateSponsorContractRequest;
use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Models\Zone;
use App\Services\Sponsors\ContractLifecycle;
use App\Services\Sponsors\ContractOverlapGuard;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorAudit;
use App\Services\Sponsors\SponsorCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminSponsorContractsController extends Controller
{
    public function __construct(
        private ContractLifecycle $lifecycle,
        private ContractOverlapGuard $overlapGuard,
        private PlacementCatalog $catalog,
        private SponsorAudit $audit,
        private SponsorCache $cache,
    ) {}

    public function create(Sponsor $sponsor): View
    {
        $this->authorize('create', SponsorContract::class);

        return view('admin.sponsors.contracts.create', [
            'sponsor' => $sponsor,
            'contract' => new SponsorContract(['sponsor_id' => $sponsor->id]),
            'zones' => Zone::query()->active()->orderBy('name')->get(),
            'catalog' => $this->catalog,
            'selectedZones' => [],
            'selectedPlacements' => [],
        ]);
    }

    public function store(StoreSponsorContractRequest $request, Sponsor $sponsor): RedirectResponse
    {
        $contract = new SponsorContract($request->safe()->except(['zones', 'placements']));
        $contract->sponsor_id = $sponsor->id;

        $this->guardOverlap($request, $contract);

        DB::transaction(function () use ($contract, $request): void {
            $contract->save();
            $this->syncAssignments($contract, $request->zoneIds(), $request->placementCodes());
        });

        $this->audit->record($contract, 'sponsor.contract.created');
        $this->cache->flush();

        return redirect()
            ->route('admin.sponsors.show', $sponsor)
            ->with('success', __('sponsors.flash.contract_created'));
    }

    public function edit(SponsorContract $contract): View
    {
        $this->authorize('update', $contract);

        $contract->load(['zones', 'placements', 'creatives']);

        return view('admin.sponsors.contracts.edit', [
            'sponsor' => $contract->sponsor,
            'contract' => $contract,
            'zones' => Zone::query()->active()->orderBy('name')->get(),
            'catalog' => $this->catalog,
            'selectedZones' => $contract->zones->pluck('id')->all(),
            'selectedPlacements' => $contract->placementCodes(),
            'activationProblems' => $this->lifecycle->activationProblems($contract),
        ]);
    }

    public function update(UpdateSponsorContractRequest $request, SponsorContract $contract): RedirectResponse
    {
        $contract->fill($request->safe()->except(['zones', 'placements']));

        $this->guardOverlap($request, $contract);

        $changes = $this->audit->diff($contract, ['starts_at', 'ends_at', 'package_code', 'agreed_amount', 'reference']);

        DB::transaction(function () use ($contract, $request): void {
            $contract->save();
            $this->syncAssignments($contract, $request->zoneIds(), $request->placementCodes());
        });

        $this->audit->record($contract, 'sponsor.contract.updated', $changes);
        $this->cache->flush();

        return redirect()
            ->route('admin.sponsors.contracts.edit', $contract)
            ->with('success', __('sponsors.flash.contract_updated'));
    }

    public function activate(SponsorContract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        $this->lifecycle->activate($contract);

        return back()->with('success', __('sponsors.flash.contract_activated'));
    }

    public function suspend(SponsorContract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        $this->lifecycle->suspend($contract);

        return back()->with('success', __('sponsors.flash.contract_suspended'));
    }

    public function resume(SponsorContract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        $this->lifecycle->resume($contract);

        return back()->with('success', __('sponsors.flash.contract_resumed'));
    }

    public function cancel(SponsorContract $contract): RedirectResponse
    {
        $this->authorize('transition', $contract);

        $this->lifecycle->cancel($contract);

        return back()->with('success', __('sponsors.flash.contract_cancelled'));
    }

    /**
     * @param  array<int, int>  $zoneIds
     * @param  array<int, string>  $placementCodes
     */
    private function syncAssignments(SponsorContract $contract, array $zoneIds, array $placementCodes): void
    {
        $contract->zones()->sync($zoneIds);

        $contract->placements()->whereNotIn('placement_code', $placementCodes)->delete();

        foreach ($placementCodes as $code) {
            $contract->placements()->firstOrCreate(['placement_code' => $code]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function guardOverlap(StoreSponsorContractRequest $request, SponsorContract $contract): void
    {
        if ($request->filled('overlap_reason')) {
            return;
        }

        $conflicts = $this->overlapGuard->conflicts($contract, $request->zoneIds(), $request->placementCodes());

        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                'overlap_reason' => [__('sponsors.validation.overlap_detected')],
            ]);
        }
    }
}
