<?php

namespace Database\Factories;

use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SponsorContractFactory extends Factory
{
    protected $model = SponsorContract::class;

    public function definition(): array
    {
        return [
            'sponsor_id' => Sponsor::factory()->servable(),
            'reference' => 'MM-'.Str::upper(Str::random(8)),
            'package_code' => 'zone_supporter',
            'status' => SponsorContractStatus::Draft,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'currency' => 'ARS',
            'agreed_amount' => 25000,
            'internal_notes' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => SponsorContractStatus::Active]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorContractStatus::Active,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorContractStatus::Scheduled,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addMonth(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorContractStatus::Suspended,
            'suspended_at' => now(),
        ]);
    }
}
