<?php

namespace App\View\Components\Pet;

use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * "Avisar el reencuentro" call to action. Worded and styled as a report the
 * family files, never as news that the pet is already home. Renders nothing
 * unless the viewer may close the case, so callers can drop it anywhere
 * without repeating the gate.
 */
class ReunionCta extends Component
{
    public bool $show;

    public string $url;

    public string $headline;

    public string $subline;

    public string $label;

    public function __construct(
        public Pet $pet,
        public string $variant = 'banner',
    ) {
        $this->show = $pet->canReportReunionBy(auth()->user());
        $this->url = route('pet.action.reunited.create', $pet);

        $name = trim((string) $pet->name);
        $isLost = ! is_null($pet->lostPet);

        $this->headline = $isLost
            ? ($name !== '' ? "¿Volvió a casa {$name}?" : '¿Tu mascota volvió a casa?')
            : ($name !== '' ? "¿{$name} volvió con su familia?" : '¿Volvió con su familia?');

        $this->subline = 'Si ya está con su familia, avisanos: cerramos el aviso y sumamos la historia. Lleva menos de un minuto.';

        $this->label = 'Avisar el reencuentro';
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.reunion-cta');
    }
}
