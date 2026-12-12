<?php

namespace App\View\Components\Ui;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Button extends Component
{
    public function __construct(
        public ?string $href = null,
        public string $variant = 'primary',
        public ?string $size = null,
        public bool $outline = false,
        public string $type = 'button',
    ) {}

    /**
     * daisyUI classes for the requested variant, size and style.
     */
    public function classes(): string
    {
        return collect([
            'dui-btn',
            $this->variant !== '' ? 'dui-btn-'.$this->variant : null,
            $this->size !== null ? 'dui-btn-'.$this->size : null,
            $this->outline ? 'dui-btn-outline' : null,
        ])->filter()->implode(' ');
    }

    public function render(): View|Closure|string
    {
        return view('components.ui.button');
    }
}
