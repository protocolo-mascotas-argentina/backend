<?php

namespace App\View\Components;

use Illuminate\View\Component;

class GoogleMap extends Component
{
    public $coordinates;

    public function __construct($coordinates)
    {
        $this->coordinates = $coordinates;
    }

    public function render()
    {
        $apiKey = config('services.google.apikey-js');

        return view('components.google-map', ['apiKey' => $apiKey]);
    }
}
