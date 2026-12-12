<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The "miembros" line under the wall's bio, read like an Instagram follower
 * count: a small stack of faces and the number, linking to /comunidad.
 */
class WallMembers extends Component
{
    /**
     * @param  list<array{avatar:string, username:string}>  $faces
     */
    public function __construct(
        public int $count,
        public array $faces = [],
    ) {}

    /**
     * Instagram's rule in Spanish: exact up to 9.999, then "12,3 mil" and
     * "1,2 M", truncated rather than rounded so the number never overstates.
     */
    public static function abbreviate(int $count): string
    {
        return match (true) {
            $count < 10_000 => number_format($count, 0, ',', '.'),
            $count < 1_000_000 => self::truncated($count / 1_000).' mil',
            default => self::truncated($count / 1_000_000).' M',
        };
    }

    public function label(): string
    {
        return self::abbreviate($this->count);
    }

    public function render(): View
    {
        return view('components.wall-members');
    }

    private static function truncated(float $value): string
    {
        $tenths = (int) floor($value * 10);

        return $tenths % 10 === 0
            ? number_format(intdiv($tenths, 10), 0, ',', '.')
            : number_format($tenths / 10, 1, ',', '.');
    }
}
