<?php

namespace Tests\Unit\Services\Sponsors;

use App\Services\Links\LinkSafetyService;
use App\Services\Sponsors\SponsorDestinationSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(SponsorDestinationSanitizer::class)]
class SponsorDestinationSanitizerTest extends TestCase
{
    private function sanitizer(): SponsorDestinationSanitizer
    {
        config()->set('sponsors.allow_insecure_destinations', false);

        return new SponsorDestinationSanitizer(new LinkSafetyService);
    }

    public function test_it_accepts_a_public_https_destination(): void
    {
        $this->assertSame(
            'https://veterinariaelpato.com.ar/turnos',
            $this->sanitizer()->normalize('https://veterinariaelpato.com.ar/turnos')
        );
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function unsafeUrls(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html;base64,PHNjcmlwdD4='],
            'credentials in authority' => ['https://facebook.com@evil.example/'],
            'loopback' => ['https://127.0.0.1/panel'],
            'private network' => ['https://192.168.0.10/panel'],
            'local suffix' => ['https://router.local/'],
            'plain http' => ['http://veterinaria.com.ar'],
        ];
    }

    #[DataProvider('unsafeUrls')]
    public function test_it_rejects_unsafe_destinations(string $url): void
    {
        $this->assertNull($this->sanitizer()->normalize($url));
        $this->assertFalse($this->sanitizer()->isValid($url));
    }

    public function test_it_allows_http_only_when_local_development_opts_in(): void
    {
        config()->set('sponsors.allow_insecure_destinations', true);

        $sanitizer = new SponsorDestinationSanitizer(new LinkSafetyService);

        $this->assertSame('http://misionmascota.test', $sanitizer->normalize('http://misionmascota.test'));
    }

    public function test_whatsapp_destinations_are_limited_to_the_public_form(): void
    {
        $sanitizer = $this->sanitizer();

        $this->assertSame('https://wa.me/5491100000000', $sanitizer->normalizeWhatsApp('https://wa.me/5491100000000'));
        $this->assertNull($sanitizer->normalizeWhatsApp('https://evil.example/wa.me'));
    }
}
