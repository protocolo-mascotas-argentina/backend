<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSponsorCreativeRequest;
use App\Http\Requests\Admin\UpdateSponsorCreativeRequest;
use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Services\Sponsors\ContractLifecycle;
use App\Services\Sponsors\SponsorAudit;
use App\Services\Sponsors\SponsorCache;
use App\Services\Sponsors\SponsorDestinationSanitizer;
use App\Utils\Enums\SponsorCreativeStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class AdminSponsorCreativesController extends Controller
{
    public function __construct(
        private SponsorAudit $audit,
        private SponsorCache $cache,
        private SponsorDestinationSanitizer $sanitizer,
        private ContractLifecycle $lifecycle,
    ) {}

    public function create(SponsorContract $contract): View
    {
        $this->authorize('create', SponsorCreative::class);

        return view('admin.sponsors.creatives.create', [
            'contract' => $contract,
            'sponsor' => $contract->sponsor,
        ]);
    }

    public function store(StoreSponsorCreativeRequest $request, SponsorContract $contract): RedirectResponse
    {
        $creative = new SponsorCreative($request->safe()->only(['name', 'message']));
        $creative->sponsor_id = $contract->sponsor_id;
        $creative->contract_id = $contract->id;
        $creative->destination_url = $this->sanitizer->normalize($request->string('destination_url')->toString());
        $creative->status = SponsorCreativeStatus::PendingReview;
        $creative->logo_path = $this->storeLogo($request->file('logo'));
        $creative->save();

        $this->audit->record($creative, 'sponsor.creative.created');
        $this->cache->flush();

        return redirect()
            ->route('admin.sponsors.contracts.edit', $contract)
            ->with('success', __('sponsors.flash.creative_created'));
    }

    public function edit(SponsorCreative $creative): View
    {
        $this->authorize('update', $creative);

        return view('admin.sponsors.creatives.edit', [
            'creative' => $creative,
            'contract' => $creative->contract,
            'sponsor' => $creative->sponsor,
        ]);
    }

    /**
     * Any material change sends the creative back for review, so an approved
     * message can never be swapped for an unreviewed one.
     */
    public function update(UpdateSponsorCreativeRequest $request, SponsorCreative $creative): RedirectResponse
    {
        $creative->fill($request->safe()->only(['name', 'message']));
        $creative->destination_url = $this->sanitizer->normalize($request->string('destination_url')->toString());

        if ($request->hasFile('logo')) {
            $creative->logo_path = $this->storeLogo($request->file('logo'));
        }

        $changes = $this->audit->diff($creative, ['message', 'destination_url', 'logo_path']);

        $creative->save();

        if ($changes['after'] !== []) {
            $this->lifecycle->returnCreativeToReview($creative);
        }

        $this->audit->record($creative, 'sponsor.creative.updated', $changes);
        $this->cache->flush();

        return redirect()
            ->route('admin.sponsors.creatives.edit', $creative)
            ->with('success', __('sponsors.flash.creative_updated'));
    }

    public function approve(SponsorCreative $creative): RedirectResponse
    {
        $this->authorize('approve', $creative);

        $creative->forceFill([
            'status' => SponsorCreativeStatus::Approved,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->record($creative, 'sponsor.creative.approved');
        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.creative_approved'));
    }

    public function reject(Request $request, SponsorCreative $creative): RedirectResponse
    {
        $this->authorize('approve', $creative);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $creative->forceFill([
            'status' => SponsorCreativeStatus::Rejected,
            'approved_at' => null,
            'approved_by' => null,
            'rejection_reason' => $validated['rejection_reason'],
        ])->save();

        $this->audit->record($creative, 'sponsor.creative.rejected', ['after' => $validated]);
        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.creative_rejected'));
    }

    private function storeLogo(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        return $file->store(
            config('sponsors.creative.logo_directory'),
            config('sponsors.creative.logo_disk')
        ) ?: null;
    }
}
