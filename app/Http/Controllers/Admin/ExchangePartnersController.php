<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExchangeInboundStatus;
use App\Enums\ExchangePartnerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveExchangePartnerRequest;
use App\Http\Requests\Admin\ResolveExchangeMatchProposalRequest;
use App\Models\ExchangeChange;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangeMatchProposal;
use App\Models\ExchangePartner;
use App\Services\Exchange\Inbound\InboundCases;
use App\Settings\ExchangeSettings;
use App\Settings\MatchingSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/**
 * The platforms exchanging cases with us: approve who asked, pause someone
 * instantly while something is looked into, revoke for good, and see what each
 * one has been reading.
 */
class ExchangePartnersController extends Controller
{
    public function index(ExchangeSettings $settings, MatchingSettings $matching): View
    {
        $partners = ExchangePartner::query()->with('user')->latest()->get();

        $usage = Activity::query()
            ->where('log_name', 'meidam')
            ->where('causer_type', (new ExchangePartner)->getMorphClass())
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('causer_id, count(*) as calls')
            ->groupBy('causer_id')
            ->pluck('calls', 'causer_id');

        return view('admin.exchange-partners.index', [
            'partners' => $partners,
            'usage' => $usage,
            'enabled' => (bool) config('biz.exchange.enabled'),
            'sharedCases' => ExchangeChange::query()->where('event', ExchangeChange::UPSERT)->count(),
            'abilities' => ExchangePartner::ABILITIES,
            'proposals' => ExchangeMatchProposal::query()
                ->where('status', ExchangeMatchProposal::RECEIVED)
                ->with(['partner', 'post.petable'])
                ->oldest()
                ->get(),
            'inboundEnabled' => $settings->inboundEnabled,
            'backlogAlert' => $settings->backlogAlert,
            'inboundCases' => $this->inboundCases($matching->matchThreshold),
            'matchThreshold' => $matching->matchThreshold,
        ]);
    }

    /**
     * What staff act on first (held, failed, hidden), then the latest published
     * ones with the coincidences worth telling their partner about.
     *
     * @return Collection<int, ExchangeInboundCase>
     */
    private function inboundCases(int $matchThreshold): Collection
    {
        $relations = ['partner', 'foundPet.petable', 'duplicateOf.petable', 'outboundMatches'];

        $pending = ExchangeInboundCase::query()
            ->where(fn ($query) => $query->whereIn('status', [ExchangeInboundStatus::Held, ExchangeInboundStatus::Failed])->orWhereNotNull('hidden_at'))
            ->with($relations)
            ->oldest('updated_at')
            ->limit(100)
            ->get();

        $published = ExchangeInboundCase::query()
            ->where('status', ExchangeInboundStatus::Published)
            ->whereNull('hidden_at')
            ->with([...$relations, 'foundPet.comparisons' => fn ($query) => $query->where('match', '>=', $matchThreshold)->orderByDesc('match')->with('lostPet.petable')])
            ->latest('updated_at')
            ->limit(30)
            ->get();

        return $pending->concat($published);
    }

    public function show(ExchangePartner $exchangePartner): View
    {
        return view('admin.exchange-partners.show', [
            'partner' => $exchangePartner,
            'inboundCounts' => $exchangePartner->inboundCases()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
                ->mapWithKeys(fn (int $total, string $status): array => [ExchangeInboundStatus::from($status)->label() => $total]),
            'calls' => Activity::query()
                ->where('log_name', 'meidam')
                ->whereMorphedTo('causer', $exchangePartner)
                ->latest()
                ->paginate(50),
        ]);
    }

    public function approve(ApproveExchangePartnerRequest $request, ExchangePartner $exchangePartner): RedirectResponse
    {
        $exchangePartner->update([
            'status' => ExchangePartnerStatus::Active,
            'abilities' => array_values($request->validated('abilities')),
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'paused_at' => null,
        ]);

        $exchangePartner->tokens()->update(['abilities' => json_encode($exchangePartner->abilities)]);

        return $this->done($request, $exchangePartner, 'aprobó el acceso al intercambio', "{$exchangePartner->name} ya puede generar su clave.");
    }

    public function pause(Request $request, ExchangePartner $exchangePartner): RedirectResponse
    {
        $exchangePartner->update(['status' => ExchangePartnerStatus::Paused, 'paused_at' => now()]);

        return $this->done($request, $exchangePartner, 'pausó el acceso al intercambio', "{$exchangePartner->name} queda pausada: sus claves se rechazan desde ya.");
    }

    public function revoke(Request $request, ExchangePartner $exchangePartner, InboundCases $cases): RedirectResponse
    {
        $exchangePartner->tokens()->delete();
        $exchangePartner->update(['status' => ExchangePartnerStatus::Revoked, 'revoked_at' => now()]);

        $hidden = $cases->hideAllFor($exchangePartner);

        return $this->done($request, $exchangePartner, 'revocó el acceso al intercambio', "{$exchangePartner->name} queda revocada y sus claves, borradas.".($hidden > 0 ? " Ocultamos sus {$hidden} casos publicados." : ''));
    }

    /**
     * A moderator looked at a proposed coincidence: either it goes on to be
     * worked like any other, or it is set aside.
     */
    public function resolveProposal(ResolveExchangeMatchProposalRequest $request, ExchangeMatchProposal $proposal): RedirectResponse
    {
        $proposal->update([
            'status' => $request->validated('status'),
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        activity('meidam')->causedBy($request->user())->performedOn($proposal)->withProperties(['status' => $proposal->status])->log('resolvió una coincidencia propuesta');

        return redirect()->route('admin.exchange-partners.index')->with('success', $proposal->reference().' quedó '.($proposal->status === ExchangeMatchProposal::REVIEWED ? 'revisada' : 'descartada').'.');
    }

    private function done(Request $request, ExchangePartner $partner, string $log, string $message): RedirectResponse
    {
        activity('meidam')->causedBy($request->user())->performedOn($partner)->log($log);

        return redirect()->route('admin.exchange-partners.index')->with('success', $message);
    }
}
