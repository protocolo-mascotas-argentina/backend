<?php

namespace App\View\Components\Comparison;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Warns that one side of a comparison has too few photos to judge it well,
 * and asks for more.
 */
class FewPhotos extends Component
{
    /**
     * Below this many photos a side is too thin to compare with confidence.
     */
    public const MIN_PHOTOS = 3;

    /**
     * @var array<int, string>
     */
    public array $names;

    /**
     * @param  array<int, array{name: string, photos: int}>  $sides
     */
    public function __construct(array $sides)
    {
        $this->names = collect($sides)
            ->filter(fn (array $side): bool => $side['photos'] < self::MIN_PHOTOS)
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    public function shouldRender(): bool
    {
        return $this->names !== [];
    }

    public function render(): View|Closure|string
    {
        return view('components.comparison.few-photos', [
            'subject' => collect($this->names)->map(fn (string $name): string => "de {$name}")->join(', ', ' y '),
        ]);
    }
}
