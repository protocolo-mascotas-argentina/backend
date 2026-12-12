<?php

namespace App\View\Components;

use App\Services\Press\PressArticle;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PressPill extends Component
{
    public function __construct(public PressArticle $article) {}

    public function render(): View|Closure|string
    {
        return view('components.press-pill');
    }
}
