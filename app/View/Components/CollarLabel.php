<?php

namespace App\View\Components;

use App\Utils\Enums\Collar;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class CollarLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        protected ?string $collar,
        protected ?string $collarDescription,
        protected ?string $collarColor,
    ) {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $label = match ($this->collar) {
            Collar::YES->value => 'Con Collar',
            Collar::NO->value => 'Sin Collar',
            Collar::UNDETERMINED->value => 'Indeterminado',
            default => 'S/D',
        };

        return view('components.collar-label', [
            'label' => $label,
            'collar' => $this->collar,
            'collarDescription' => $this->collarDescription ?? null,
            'collarColor' => $this->collarColor ?? null,
        ]);
    }
}
