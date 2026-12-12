<?php

namespace App\View\Components;

use Illuminate\View\Component;

/**
 * A number of seconds written the way a person reads a stopwatch: "4 min 20 s".
 */
class Duration extends Component
{
    public string $formatted;

    public function __construct(public ?int $seconds = null, public string $placeholder = '—')
    {
        $this->formatted = $this->format($seconds);
    }

    public function render(): string
    {
        return '{{ $formatted }}';
    }

    private function format(?int $seconds): string
    {
        if ($seconds === null || $seconds < 0) {
            return $this->placeholder;
        }

        if ($seconds < 60) {
            return $seconds.' s';
        }

        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        if ($minutes < 60) {
            return $rest === 0 ? $minutes.' min' : $minutes.' min '.$rest.' s';
        }

        $hours = intdiv($minutes, 60);
        $minutes %= 60;

        return $minutes === 0 ? $hours.' h' : $hours.' h '.$minutes.' min';
    }
}
