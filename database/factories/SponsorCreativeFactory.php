<?php

namespace Database\Factories;

use App\Models\Sponsor;
use App\Models\SponsorCreative;
use App\Utils\Enums\SponsorCreativeStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class SponsorCreativeFactory extends Factory
{
    protected $model = SponsorCreative::class;

    public function definition(): array
    {
        return [
            'sponsor_id' => Sponsor::factory(),
            'contract_id' => null,
            'name' => 'Pieza '.$this->faker->word(),
            'logo_path' => 'sponsors/logos/ejemplo.png',
            'message' => 'Ayudamos a sostener las alertas comunitarias del barrio.',
            'destination_url' => 'https://'.$this->faker->domainName(),
            'status' => SponsorCreativeStatus::PendingReview,
            'approved_at' => null,
            'approved_by' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorCreativeStatus::Approved,
            'approved_at' => now()->subHour(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorCreativeStatus::Rejected,
            'rejection_reason' => 'No cumple la política de contenido',
        ]);
    }
}
