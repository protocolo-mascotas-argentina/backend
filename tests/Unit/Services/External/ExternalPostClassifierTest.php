<?php

namespace Tests\Unit\Services\External;

use App\Services\Ai\AiUsageRecorder;
use App\Services\External\ExternalPostClassifier;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

#[CoversClass(ExternalPostClassifier::class)]
class ExternalPostClassifierTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function phoneProvider(): array
    {
        return [
            'strips separators' => ['+54 9 (221) 123-4567', '+5492211234567'],
            'keeps plain digits' => ['2211234567', '2211234567'],
            'drops words' => ['Llamar al 2211234567', '2211234567'],
            'empty stays empty' => ['', ''],
            'too short discarded' => ['12345', ''],
        ];
    }

    #[DataProvider('phoneProvider')]
    public function test_it_sanitizes_phone_numbers(string $input, string $expected): void
    {
        $classifier = new ExternalPostClassifier(Mockery::mock(AiUsageRecorder::class));

        $method = new ReflectionMethod($classifier, 'sanitizePhone');

        $this->assertSame($expected, $method->invoke($classifier, $input));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function handleProvider(): array
    {
        return [
            'strips at sign' => ['@refugio_lp', 'refugio_lp'],
            'plain username' => ['refugio.lp', 'refugio.lp'],
            'from profile url' => ['https://instagram.com/refugio_lp/', 'refugio_lp'],
            'strips stray punctuation' => ['@refugio_lp!', 'refugio_lp'],
            'empty stays empty' => ['', ''],
        ];
    }

    #[DataProvider('handleProvider')]
    public function test_it_sanitizes_instagram_handles(string $input, string $expected): void
    {
        $classifier = new ExternalPostClassifier(Mockery::mock(AiUsageRecorder::class));

        $method = new ReflectionMethod($classifier, 'sanitizeHandle');

        $this->assertSame($expected, $method->invoke($classifier, $input));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
