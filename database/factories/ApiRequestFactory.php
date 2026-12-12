<?php

namespace Database\Factories;

use App\Enums\ApiSurface;
use App\Models\ApiRequest;
use App\Models\ExchangePartner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiRequest>
 */
class ApiRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'surface' => ApiSurface::PublicApi,
            'method' => 'GET',
            'route' => 'api.v1.pets.index',
            'path' => 'api/v1/pets',
            'operation' => null,
            'status' => 200,
            'duration_ms' => fake()->numberBetween(5, 400),
            'ip' => fake()->ipv4(),
            'user_agent' => 'curl/8.0',
            'query' => [],
            'headers' => ['accept' => 'application/json'],
            'body' => null,
            'created_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
        ];
    }

    public function status(int $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function forPartner(ExchangePartner $partner): static
    {
        return $this->state(fn () => [
            'surface' => ApiSurface::Meidam,
            'route' => 'meidam.cases.index',
            'path' => 'meidam/v1/cases',
            'exchange_partner_id' => $partner->id,
        ]);
    }
}
