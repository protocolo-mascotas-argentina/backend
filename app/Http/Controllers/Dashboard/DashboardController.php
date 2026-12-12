<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\DashboardPersona;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboard\DashboardMenu;
use App\Services\Dashboard\DashboardStats;
use App\Services\Dashboard\FamilyPanel;
use App\Services\Dashboard\ModeratorPanel;
use App\Services\Dashboard\NewcomerPanel;
use App\Services\Dashboard\PersonaResolver;
use App\Services\Dashboard\RootPanel;
use App\Services\Dashboard\TransitPanel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected PersonaResolver $personaResolver,
        protected DashboardMenu $menu,
        protected DashboardStats $stats,
        protected NewcomerPanel $newcomerPanel,
        protected FamilyPanel $familyPanel,
        protected TransitPanel $transitPanel,
        protected ModeratorPanel $moderatorPanel,
        protected RootPanel $rootPanel,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $requestedPersona = $request->query('vista');

        $persona = $this->personaResolver->resolve($user, is_string($requestedPersona) ? $requestedPersona : null);

        return view('dashboard.index', array_merge([
            'persona' => $persona,
            'availablePersonas' => $this->personaResolver->availableFor($user),
            'sections' => $this->menu->for($persona, $user),
        ], $this->panelData($persona, $user)));
    }

    /**
     * Personas still on the boilerplate get placeholder tiles; wired ones bring their own payload.
     *
     * @return array<string, mixed>
     */
    protected function panelData(DashboardPersona $persona, User $user): array
    {
        return match ($persona) {
            DashboardPersona::Newcomer => $this->newcomerPanel->for($user),
            DashboardPersona::Family => $this->familyPanel->for($user),
            DashboardPersona::Transit => $this->transitPanel->for($user),
            DashboardPersona::Moderator => $this->moderatorPanel->for($user),
            DashboardPersona::Root => $this->rootPanel->for(),
            default => ['stats' => $this->stats->for($persona)],
        };
    }
}
