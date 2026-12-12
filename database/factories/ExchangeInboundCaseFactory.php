<?php

namespace Database\Factories;

use App\Enums\ExchangeInboundStatus;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExchangeInboundCase>
 */
class ExchangeInboundCaseFactory extends Factory
{
    /**
     * A found case a partner pushed, waiting for review.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $originId = 'F-'.$this->faker->unique()->numberBetween(1000, 99999);

        return [
            'exchange_partner_id' => ExchangePartner::factory()->active(),
            'origin_id' => $originId,
            'origin_url' => "https://otraplataforma.org/casos/{$originId}",
            'status' => ExchangeInboundStatus::Held,
            'document' => [
                'meidam_version' => '0.3.0',
                'pet' => ['species' => 'D', 'size' => 3, 'coat_color_1' => '#654321', 'photos' => [['url' => "https://otraplataforma.org/fotos/{$originId}.jpg"]]],
                'found_pet' => [
                    'status' => 'A',
                    'found_at' => now()->subDay()->toDateString(),
                    'origin' => ['publisher' => 'otraplataforma.org', 'id' => $originId, 'url' => "https://otraplataforma.org/casos/{$originId}"],
                    'location' => ['country' => 'AR', 'state' => 'Buenos Aires', 'city' => 'Lanús', 'lat' => -34.706, 'lng' => -58.392],
                ],
            ],
            'event_id' => date('Ymd').'-MP-'.Str::random(20),
            'pushes' => 1,
            'last_pushed_at' => now(),
        ];
    }
}
