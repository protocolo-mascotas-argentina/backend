<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReputationLevel;
use App\Enums\ReputationSignal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Reputation\PinReputationRequest;
use App\Http\Requests\Admin\Reputation\StoreReputationEventRequest;
use App\Http\Requests\Admin\Reputation\UpdateReputationSettingsRequest;
use App\Http\Requests\Admin\Reputation\VoidReputationEventRequest;
use App\Models\ReputationEvent;
use App\Models\ReputationPin;
use App\Models\User;
use App\Services\Reputation\ReputationLedger;
use App\Services\Reputation\ReputationScorer;
use App\Settings\ReputationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Reputación: how many accounts sit on each paw, who is restricted or pinned,
 * each account's full ledger (with weights, for staff only) and the tools to
 * add, void and pin. Thresholds and weights need `system`.
 */
class ReputationAdminController extends Controller
{
    public function __construct(private ReputationLedger $ledger) {}

    public function index(Request $request, ReputationSettings $settings): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.reputation.index', [
            'counts' => User::query()->selectRaw('reputation_level, count(*) as total')->groupBy('reputation_level')->pluck('total', 'reputation_level'),
            'levels' => ReputationLevel::cases(),
            'restricted' => User::query()->where('reputation_level', ReputationLevel::Restricted)->orderByDesc('reputation_level_at')->limit(50)->get(),
            'pins' => ReputationPin::query()->with(['user', 'pinner'])->latest()->limit(50)->get(),
            'recent' => ReputationEvent::query()->whereNotNull('actor_id')->with(['user', 'actor'])->latest('id')->limit(30)->get(),
            'results' => $search === '' ? collect() : User::query()
                ->where(fn ($query) => $query->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")->orWhere('id', $search))
                ->limit(25)
                ->get(),
            'search' => $search,
            'settings' => $settings,
            'signals' => ReputationSignal::cases(),
        ]);
    }

    public function show(User $user, ReputationScorer $scorer): View
    {
        $events = $user->reputationEvents()->with(['actor', 'voider'])->latest('occurred_at')->latest('id')->get();
        $standing = $scorer->standing($user);

        return view('admin.reputation.show', [
            'user' => $user,
            'standing' => $standing,
            'events' => $events,
            'counted' => array_flip($standing->countedEventIds),
            'scorer' => $scorer,
            'pin' => $user->reputationPin()->with('pinner')->first(),
            'manualSignals' => ReputationSignal::manualCases(),
            'levels' => ReputationLevel::cases(),
        ]);
    }

    public function storeEvent(StoreReputationEventRequest $request, User $user): RedirectResponse
    {
        $this->ledger->record(
            $user,
            $request->signal(),
            $request->user(),
            $request->validated('reason'),
            weight: $request->signedWeight(),
            permanent: $request->boolean('permanent'),
        );

        return back()->with('success', 'Señal registrada: '.$request->signal()->label().'.');
    }

    public function voidEvent(VoidReputationEventRequest $request, User $user, ReputationEvent $event): RedirectResponse
    {
        abort_unless($event->user_id === $user->id && ! $event->isVoided(), 404);

        $this->ledger->void($event, $request->user(), $request->validated('void_reason'));

        return back()->with('success', 'Señal anulada.');
    }

    public function pin(PinReputationRequest $request, User $user): RedirectResponse
    {
        $expiresAt = $request->validated('expires_at') ? Carbon::parse($request->validated('expires_at'))->endOfDay() : null;

        $this->ledger->pin($user, ReputationLevel::from($request->validated('level')), $request->user(), $request->validated('pin_reason'), $expiresAt);

        return back()->with('success', 'Nivel fijado.');
    }

    public function unpin(Request $request, User $user): RedirectResponse
    {
        $this->ledger->unpin($user, $request->user());

        return back()->with('success', 'Se quitó el nivel fijo: vuelve a mandar el historial.');
    }

    public function refresh(User $user): RedirectResponse
    {
        $this->ledger->rebuildUser($user);

        return back()->with('success', 'Reputación recalculada.');
    }

    public function updateSettings(UpdateReputationSettingsRequest $request, ReputationSettings $settings): RedirectResponse
    {
        $settings->bronzeScore = (int) $request->validated('bronze_score');
        $settings->silverScore = (int) $request->validated('silver_score');
        $settings->restrictedScore = (int) $request->validated('restricted_score');
        $settings->silverMinAccountDays = (int) $request->validated('silver_min_account_days');
        $settings->positiveMonths = (int) $request->validated('positive_months');
        $settings->negativeMonths = (int) $request->validated('negative_months');
        $settings->communityActiveMonths = (int) $request->validated('community_active_months');
        $settings->blockedByThreshold = (int) $request->validated('blocked_by_threshold');
        $settings->blockedByDays = (int) $request->validated('blocked_by_days');
        $settings->weights = collect($request->validated('weights') ?? [])
            ->reject(fn ($weight, string $signal): bool => $weight === null || (int) $weight === ReputationSignal::from($signal)->defaultWeight())
            ->map(fn ($weight): int => (int) $weight)
            ->all();
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'info', 'settings' => $request->validated()])
            ->log('cambió los ajustes de reputación');

        return back()->with('success', 'Ajustes de reputación guardados. Los niveles se actualizan esta noche o al recalcular cada cuenta.');
    }
}
