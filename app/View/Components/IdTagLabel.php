<?php

namespace App\View\Components;

use App\Utils\Enums\IdTag;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class IdTagLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(protected ?string $idtag)
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $label = match ($this->idtag) {
            IdTag::YES->value => 'Con Chapita',
            IdTag::NO->value => 'Sin Chapita',
            IdTag::UNDETERMINED->value => 'Indeterminado',
            default => 'S/D',
        };

        return view('components.id-tag-label', [
            'label' => $label,
            'idtag' => $this->idtag,
        ]);
    }
}
