<?php

namespace App\Http\Controllers;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Http\Requests\StoreUserIntakeRequest;
use App\Models\UserIntake;
use App\Services\Intake\BusinessIntakeAnnouncer;
use App\Services\Intake\IntakeGate;
use App\Services\Intake\IntakeNextStep;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Contanos sobre vos": accounts that never posted say why they joined and who
 * they are. The wall sends them here; afterwards the same form edits the
 * answer from the profile.
 */
class UserIntakeController extends Controller
{
    public function __construct(private IntakeGate $gate, private SEOManager $seoManager, private BusinessIntakeAnnouncer $announcer) {}

    public function show(Request $request): View
    {
        $intake = $request->user()->intake;
        $this->seo('Contanos sobre vos - Misión Mascota');

        return view('intake.show', [
            'intake' => $intake,
            'intents' => UserIntent::cases(),
            'identities' => UserIdentity::cases(),
            'otherIntent' => UserIntent::Other->value,
            'otherIdentity' => UserIdentity::Other->value,
            'businessIdentities' => array_map(fn (UserIdentity $identity): string => $identity->value, UserIdentity::businesses()),
            'canSnooze' => ! $intake?->isAnswered() && $this->gate->mustAsk($request->user()) && $this->gate->canSnooze($intake),
        ]);
    }

    public function store(StoreUserIntakeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previous = $user->intake;
        $wasBusiness = (bool) $previous?->identity?->isBusiness();

        $intake = UserIntake::query()->updateOrCreate(
            ['user_id' => $user->id],
            [...$request->intake(), 'answered_at' => $previous->answered_at ?? now()],
        );
        $user->setRelation('intake', $intake);

        activity()
            ->causedBy($user)
            ->performedOn($intake)
            ->withProperties(['type' => 'info'])
            ->log($previous?->isAnswered() ? 'actualizó lo que nos contó sobre sí' : 'nos contó sobre sí');

        if (! $wasBusiness && $intake->identity->isBusiness()) {
            $this->announcer->announce($intake);
        }

        return redirect()->route('intake.thanks');
    }

    public function thanks(Request $request, IntakeNextStep $nextStep): View|RedirectResponse
    {
        $intake = $request->user()->intake;

        if (! $intake?->isAnswered()) {
            return redirect()->route('intake.show');
        }

        $this->seo('¡Gracias! - Misión Mascota');

        return view('intake.thanks', [
            'intake' => $intake,
            ...$nextStep->for($intake),
        ]);
    }

    public function snooze(Request $request): RedirectResponse
    {
        if (! $this->gate->snooze($request->user())) {
            return redirect()->route('intake.show')
                ->with('error', 'Ya lo dejaste para más tarde. Contanos ahora, es un minuto.');
        }

        return redirect()->intended(route('home'));
    }

    /**
     * Back to wherever the wall stopped them.
     */
    public function continue(): RedirectResponse
    {
        return redirect()->intended(route('home'));
    }

    private function seo(string $title): void
    {
        $this->seoManager->apply($title);
        $this->seoManager->noIndex();
    }
}
