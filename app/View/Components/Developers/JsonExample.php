<?php

namespace App\View\Components\Developers;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * A JSON value pretty-printed in a code block, the way spec pages show examples.
 */
class JsonExample extends Component
{
    public string $json;

    public function __construct(mixed $value)
    {
        $this->json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function render(): View|Closure|string
    {
        return view('components.developers.json-example');
    }
}
