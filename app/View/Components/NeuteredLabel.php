<?php

namespace App\View\Components;

use App\Utils\Enums\Neutered;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NeuteredLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(protected ?string $neutered)
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $label = match ($this->neutered) {
            Neutered::YES->value => 'Mascota Esterilizada',
            Neutered::NO->value => 'Mascota No Esterilizada',
            Neutered::UNDETERMINED->value => 'No se sabe',
            default => 'S/D',
        };

        return view('components.neutered-label', [
            'neutered' => $this->neutered,
            'label' => $label,
        ]);
    }
}
