<?php

namespace Tests\Unit\Utils\Instagram;

use App\Utils\Instagram\InstagramHandle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(InstagramHandle::class)]
class InstagramHandleTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function handles(): array
    {
        return [
            'bare username' => ['fulanito', 'fulanito'],
            'leading at' => ['@fulanito', 'fulanito'],
            'profile url' => ['https://www.instagram.com/fulanito/', 'fulanito'],
            'profile url with query' => ['instagram.com/fulanito?igshid=abc', 'fulanito'],
            'surrounding spaces' => ['  @fulanito  ', 'fulanito'],
            'dots and underscores kept' => ['@ful.an_ito', 'ful.an_ito'],
            'invalid characters dropped' => ['fulanito 🐶!', 'fulanito'],
            'empty string' => ['', null],
            'only punctuation' => ['@@@', null],
            'null' => [null, null],
        ];
    }

    #[DataProvider('handles')]
    public function test_normalize_reduces_input_to_a_bare_username(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, InstagramHandle::normalize($input));
    }

    public function test_url_builds_a_profile_link_from_any_accepted_form(): void
    {
        $this->assertSame('https://instagram.com/fulanito', InstagramHandle::url('@fulanito'));
        $this->assertSame('https://instagram.com/fulanito', InstagramHandle::url('https://www.instagram.com/fulanito/'));
    }

    public function test_url_is_null_when_there_is_no_handle(): void
    {
        $this->assertNull(InstagramHandle::url(null));
        $this->assertNull(InstagramHandle::url('  '));
    }
}
