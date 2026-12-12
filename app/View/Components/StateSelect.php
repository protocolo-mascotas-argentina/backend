<?php

namespace App\View\Components;

use Illuminate\View\Component;

class StateSelect extends Component
{
    public array $states;

    public $selected;

    public function __construct($selected = null)
    {
        $this->states = config('biz.geo.states') ?? [];
        $this->selected = $selected;
    }

    public function render()
    {
        return view('components.state-select');
    }
}
