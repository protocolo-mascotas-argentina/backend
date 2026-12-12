<?php

namespace Tests\Feature\Exchange\Concerns;

use App\Actions\GenerateThumbnail;
use App\Actions\GenerateXSmallThumbnail;
use App\Actions\GeoCodeLocation;
use App\Enums\ExchangePartnerStatus;
use App\Models\ExchangePartner;
use App\Services\Exchange\Inbound\PublicHostResolver;
use App\Settings\ExchangeSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * A partner allowed to push found cases, and the documents it pushes.
 */
trait BuildsInboundDocuments
{
    protected function pushingPartner(array $attributes = []): ExchangePartner
    {
        config(['biz.exchange.enabled' => true, 'biz.exchange.publisher' => 'misionmascota.org']);

        $settings = app(ExchangeSettings::class);
        $settings->inboundEnabled = true;
        $settings->save();

        return ExchangePartner::factory()->create([
            'name' => 'Otra Plataforma',
            'publisher' => 'otraplataforma.org',
            'status' => ExchangePartnerStatus::Active,
            'abilities' => ExchangePartner::ABILITIES,
            'approved_at' => now(),
            'write_terms_accepted_at' => now(),
            ...$attributes,
        ]);
    }

    /**
     * A valid push, with dot-notation overrides; a null value drops the key.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function document(array $overrides = []): array
    {
        $document = [
            'meidam_version' => '0.3.0',
            'pet' => [
                'species' => 'D',
                'gender' => 'M',
                'size' => 3,
                'coat_length' => 1,
                'coat_color_1' => '#654321',
                'coat_color_2' => '#FFFFFF',
                'collar' => 'Y',
                'description' => 'Mancha blanca en el pecho, muy sociable.',
                'photos' => [['url' => 'https://otraplataforma.org/fotos/F-5521-1.jpg']],
            ],
            'found_pet' => [
                'status' => 'A',
                'found_at' => now()->subDays(2)->toDateString(),
                'origin' => ['publisher' => 'otraplataforma.org', 'id' => 'F-5521', 'url' => 'https://otraplataforma.org/casos/F-5521'],
                'location' => ['country' => 'AR', 'state' => 'Buenos Aires', 'city' => 'Lanús', 'lat' => -34.706, 'lng' => -58.392],
                'storytelling' => 'Estaba en la parada del colectivo, asustado pero sano.',
            ],
        ];

        foreach ($overrides as $key => $value) {
            $value === null ? Arr::forget($document, $key) : Arr::set($document, $key, $value);
        }

        return $document;
    }

    /**
     * Photo hosts resolve to a public address, every photo url answers with a
     * real jpeg, and the processing side effects that call out are stubbed.
     */
    protected function fakeOutside(): void
    {
        $this->mock(PublicHostResolver::class, fn ($mock) => $mock->shouldReceive('publicAddress')->andReturn('203.0.113.10'));
        $this->mock(GeoCodeLocation::class, fn ($mock) => $mock->shouldReceive('execute')->andReturn([]));
        $this->mock(GenerateThumbnail::class, fn ($mock) => $mock->shouldReceive('execute')->andReturnTrue());
        $this->mock(GenerateXSmallThumbnail::class, fn ($mock) => $mock->shouldReceive('execute')->andReturnTrue());

        Http::preventStrayRequests();
        Http::fake([
            'otraplataforma.org/fotos/*' => Http::response($this->jpeg(), 200, ['Content-Type' => 'image/jpeg']),
            'otraplataforma.org/rotas/*' => Http::response('<html>not found</html>', 200),
        ]);
    }

    protected function jpeg(): string
    {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 120, 80, 40));
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }
}
