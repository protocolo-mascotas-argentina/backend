<?php

namespace Tests\Unit\View\Components;

use App\View\Components\WallMembers;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(WallMembers::class)]
class WallMembersTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function counts(): array
    {
        return [
            'zero' => [0, '0'],
            'small' => [87, '87'],
            'exact with thousands separator' => [9_999, '9.999'],
            'ten thousand' => [10_000, '10 mil'],
            'one decimal' => [12_345, '12,3 mil'],
            'truncates instead of rounding' => [12_999, '12,9 mil'],
            'drops a trailing zero decimal' => [120_049, '120 mil'],
            'just under a million' => [999_999, '999,9 mil'],
            'a million' => [1_000_000, '1 M'],
            'millions with a decimal' => [1_250_000, '1,2 M'],
            'thousands of millions' => [1_500_000_000, '1.500 M'],
        ];
    }

    #[DataProvider('counts')]
    public function test_it_abbreviates_counts_like_instagram(int $count, string $expected): void
    {
        $this->assertSame($expected, WallMembers::abbreviate($count));
    }

    public function test_the_label_uses_the_component_count(): void
    {
        $this->assertSame('12,3 mil', (new WallMembers(12_345))->label());
    }
}
