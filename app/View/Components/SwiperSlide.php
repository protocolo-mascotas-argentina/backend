<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SwiperSlide extends Component
{
    public string $icon;

    public string $bgColor;

    public string $title;

    public string $paragraph;

    public ?string $ctaText;

    public ?string $ctaLink;

    /**
     * Create a new component instance.
     */
    public function __construct(
        string $icon = 'https://cdn-icons-png.flaticon.com/512/616/616554.png',
        string $bgColor = '#fff',
        string $title = 'Default Title',
        string $paragraph = 'This is a sample paragraph text.',
        ?string $ctaText = null,
        ?string $ctaLink = null
    ) {
        $this->icon = $icon;
        $this->bgColor = $bgColor;
        $this->title = $title;
        $this->paragraph = $paragraph;
        $this->ctaText = $ctaText;
        $this->ctaLink = $ctaLink;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.swiper-slide');
    }
}
