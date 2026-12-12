<?php

namespace Tests\Unit\Utils;

use App\Utils\Phone\ArgentinePhone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArgentinePhone::class)]
class ArgentinePhoneTest extends TestCase
{
    /**
     * @return array<string, array{0: string|null, 1: string|null}>
     */
    public static function numbers(): array
    {
        return [
            'buenos aires' => ['1123456789', '11 2345-6789'],
            'interior' => ['3515551234', '351 555-1234'],
            'international mobile' => ['+54 9 11 2345-6789', '11 2345-6789'],
            'leading zero' => ['0221 456 7890', '221 456-7890'],
            'with 15 in buenos aires' => ['11 15 2345 6789', '11 2345-6789'],
            'with 15 in the interior' => ['351 15 555 1234', '351 555-1234'],
            'too short' => ['4567890', null],
            'empty' => [null, null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_it_reads_numbers_back_the_way_people_say_them(?string $typed, ?string $expected): void
    {
        $this->assertSame($expected, ArgentinePhone::display($typed));
    }
}
