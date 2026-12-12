<?php

namespace App\View\Composers;

use App\Services\Dashboard\DashboardMenu;
use App\Services\Dashboard\PersonaResolver;
use Illuminate\View\View;

/**
 * Feeds the sidebar and topbar of {@see resources/views/layouts/dashboard.blade.php}
 * so any page can extend the panel layout without repeating the persona and menu
 * wiring. Values already supplied by the controller win.
 */
class DashboardLayoutComposer
{
    public function __construct(
        private PersonaResolver $personaResolver,
        private DashboardMenu $menu,
    ) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        $data = $view->getData();
        $persona = $data['persona'] ?? $this->personaResolver->resolve($user);

        $view->with(array_merge([
            'persona' => $persona,
            'availablePersonas' => $this->personaResolver->availableFor($user),
            'sections' => $this->menu->for($persona, $user),
        ], $data));
    }
}
