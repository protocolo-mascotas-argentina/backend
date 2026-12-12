<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSponsorRequest;
use App\Http\Requests\Admin\UpdateSponsorRequest;
use App\Models\Sponsor;
use App\Models\Zone;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorAudit;
use App\Services\Sponsors\SponsorCache;
use App\Services\Sponsors\SponsorDestinationSanitizer;
use App\Utils\Enums\SponsorCategory;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminSponsorsController extends Controller
{
    public function __construct(
        private SponsorAudit $audit,
        private SponsorCache $cache,
        private SponsorDestinationSanitizer $sanitizer,
        private PlacementCatalog $catalog,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sponsor::class);

        $sponsors = Sponsor::query()
            ->withCount(['contracts as active_contracts_count' => fn (Builder $query) => $query
                ->where('status', SponsorContractStatus::Active),
            ])
            ->with(['contracts' => fn ($query) => $query->with('zones')->orderBy('ends_at')])
            ->when($request->filled('search'), fn (Builder $query) => $query
                ->where('name', 'like', '%'.$request->string('search').'%')
            )
            ->when($request->filled('category'), fn (Builder $query) => $query
                ->where('category', $request->string('category'))
            )
            ->when($request->filled('status'), fn (Builder $query) => $query
                ->where('status', $request->string('status'))
            )
            ->when($request->filled('verification_status'), fn (Builder $query) => $query
                ->where('verification_status', $request->string('verification_status'))
            )
            ->when($request->filled('zone'), fn (Builder $query) => $query
                ->whereHas('contracts.zones', fn (Builder $zoneQuery) => $zoneQuery
                    ->where('zones.id', $request->integer('zone'))
                )
            )
            ->when($request->boolean('ending_soon'), fn (Builder $query) => $query
                ->whereHas('contracts', fn (Builder $contractQuery) => $contractQuery
                    ->whereIn('status', [SponsorContractStatus::Active, SponsorContractStatus::Scheduled])
                    ->whereBetween('ends_at', [now(), now()->addDays(30)])
                )
            )
            ->orderBy('name')
            ->get();

        return view('admin.sponsors.index', [
            'sponsors' => $sponsors,
            'zones' => Zone::query()->active()->orderBy('name')->get(),
            'categories' => SponsorCategory::cases(),
            'statuses' => SponsorStatus::cases(),
            'verificationStatuses' => SponsorVerificationStatus::cases(),
            'filters' => $request->only(['search', 'category', 'status', 'verification_status', 'zone', 'ending_soon']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Sponsor::class);

        return view('admin.sponsors.create', [
            'sponsor' => new Sponsor,
            'categories' => SponsorCategory::cases(),
            'statuses' => SponsorStatus::cases(),
        ]);
    }

    public function store(StoreSponsorRequest $request): RedirectResponse
    {
        $sponsor = new Sponsor($this->attributes($request->validated()));
        $sponsor->slug = $this->uniqueSlug($request->string('name')->toString());
        $sponsor->verification_status = SponsorVerificationStatus::Pending;
        $sponsor->save();

        $this->audit->record($sponsor, 'sponsor.created');

        return redirect()
            ->route('admin.sponsors.show', $sponsor)
            ->with('success', __('sponsors.flash.sponsor_created'));
    }

    public function show(Sponsor $sponsor): View
    {
        $this->authorize('view', $sponsor);

        $sponsor->load([
            'contracts.zones',
            'contracts.placements',
            'contracts.creatives',
            'verifier',
        ]);

        return view('admin.sponsors.show', [
            'sponsor' => $sponsor,
            'catalog' => $this->catalog,
            'canManage' => request()->user()?->can('update', $sponsor) ?? false,
        ]);
    }

    public function edit(Sponsor $sponsor): View
    {
        $this->authorize('update', $sponsor);

        return view('admin.sponsors.edit', [
            'sponsor' => $sponsor,
            'categories' => SponsorCategory::cases(),
            'statuses' => SponsorStatus::cases(),
        ]);
    }

    public function update(UpdateSponsorRequest $request, Sponsor $sponsor): RedirectResponse
    {
        $sponsor->fill($this->attributes($request->validated()));

        $changes = $this->audit->diff($sponsor, ['name', 'status', 'website_url', 'whatsapp_url', 'category']);

        $sponsor->save();

        $this->audit->record($sponsor, 'sponsor.updated', $changes);
        $this->cache->flush();

        return redirect()
            ->route('admin.sponsors.show', $sponsor)
            ->with('success', __('sponsors.flash.sponsor_updated'));
    }

    public function verify(Sponsor $sponsor): RedirectResponse
    {
        $this->authorize('verify', $sponsor);

        $sponsor->forceFill([
            'verification_status' => SponsorVerificationStatus::Verified,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ])->save();

        $this->audit->record($sponsor, 'sponsor.verified');
        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.sponsor_verified'));
    }

    /**
     * Suspension is immediate: every contract of this sponsor stops being
     * eligible without touching its commercial dates.
     */
    public function suspend(Request $request, Sponsor $sponsor): RedirectResponse
    {
        $this->authorize('suspend', $sponsor);

        $validated = $request->validate([
            'suspension_reason' => ['required', 'string', 'max:500'],
        ]);

        $sponsor->forceFill([
            'status' => SponsorStatus::Suspended,
            'suspension_reason' => $validated['suspension_reason'],
        ])->save();

        $this->audit->record($sponsor, 'sponsor.suspended', ['after' => $validated]);
        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.sponsor_suspended'));
    }

    public function resume(Sponsor $sponsor): RedirectResponse
    {
        $this->authorize('suspend', $sponsor);

        $sponsor->forceFill([
            'status' => SponsorStatus::Active,
            'suspension_reason' => null,
        ])->save();

        $this->audit->record($sponsor, 'sponsor.resumed');
        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.sponsor_resumed'));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated): array
    {
        return array_merge($validated, [
            'website_url' => $this->sanitizer->normalize($validated['website_url'] ?? null),
            'whatsapp_url' => $this->sanitizer->normalizeWhatsApp($validated['whatsapp_url'] ?? null),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Sponsor::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
