<?php

namespace App\View\Components;

use App\Services\Press\PressArticle;
use App\Services\Press\PressCoverage;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class PressPills extends Component
{
    /**
     * @var Collection<int, PressArticle>
     */
    public Collection $articles;

    public function __construct(PressCoverage $pressCoverage, int $limit = 3)
    {
        $this->articles = $pressCoverage->featuredArticles($limit);
    }

    public function shouldRender(): bool
    {
        return $this->articles->isNotEmpty();
    }

    public function render(): View|Closure|string
    {
        return view('components.press-pills');
    }
}
