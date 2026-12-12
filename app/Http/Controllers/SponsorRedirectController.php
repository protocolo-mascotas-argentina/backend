<?php

namespace App\Http\Controllers;

use App\Models\Sponsor;
use App\Models\Zone;
use App\Services\Sponsors\SponsorEligibility;
use App\Services\Sponsors\SponsorMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The only way out to a sponsor's site.
 *
 * The request carries opaque identifiers, never a destination: the url comes
 * from the approved creative, so a tampered query string cannot turn a sponsor
 * card into an open redirect.
 */
class SponsorRedirectController extends Controller
{
    public function __construct(
        private SponsorEligibility $eligibility,
        private SponsorMetrics $metrics,
    ) {}

    public function __invoke(Request $request, Sponsor $sponsor): RedirectResponse
    {
        $validated = $request->validate([
            'contract' => ['required', 'integer'],
            'zone' => ['required', 'integer'],
            'placement' => ['required', 'string', 'max:50'],
        ]);

        $zone = Zone::query()->active()->findOrFail($validated['zone']);

        $contract = $this->eligibility->query($zone->id, $validated['placement'])
            ->whereKey($validated['contract'])
            ->where('sponsor_id', $sponsor->id)
            ->with(['creatives' => fn ($query) => $query->approved()->latest('approved_at')])
            ->first();

        abort_if($contract === null, 404);

        $creative = $contract->creatives->first();

        abort_if($creative === null, 404);

        $this->metrics->recordClick($sponsor->id, $contract->id, $zone->id, $validated['placement']);

        return redirect()->away($creative->destination_url, 302);
    }
}
