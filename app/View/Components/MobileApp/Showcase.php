<?php

namespace App\View\Components\MobileApp;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * A phone frame that fades through real screens of the phone app.
 */
class Showcase extends Component
{
    /**
     * Caption for each screen, in the order of public/img/mobile-app/screen-{n}.webp.
     */
    public const CAPTIONS = [
        'Los casos activos de tu zona',
        'La ficha de cada caso',
        'Rasgos y descripción',
        'Compartir y seguir un caso',
        'El mapa de perdidos, encontrados y vistos',
        'Cargar un caso nuevo',
        'Pasar casos de teléfono a teléfono por QR',
    ];

    public const SCREEN_COUNT = 7;

    /**
     * @var list<array{src: string, caption: string}>
     */
    public array $screens;

    public function __construct(public int $interval = 3500)
    {
        $this->screens = array_map(
            fn (int $number): array => [
                'src' => asset("/img/mobile-app/screen-{$number}.webp"),
                'caption' => self::CAPTIONS[$number - 1],
            ],
            range(1, self::SCREEN_COUNT),
        );
    }

    public function render(): View
    {
        return view('components.mobile-app.showcase');
    }
}
