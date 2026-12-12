<?php

namespace App\View\Components;

use App\Utils\Enums\Gender;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class GenderLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(protected string $gender)
    {
        // ...
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $label = match ($this->gender) {
            Gender::MALE->value => 'Macho',
            Gender::FEMALE->value => 'Hembra',
            Gender::UNDETERMINED->value => 'Indeterminado',
            default => 'S/D',
        };

        return view('components.gender-label', [
            'gender' => $this->gender,
            'label' => $label,
        ]);
    }
}
