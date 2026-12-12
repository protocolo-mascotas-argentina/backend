<?php

namespace Database\Factories;

use App\Models\Sponsor;
use App\Utils\Enums\SponsorCategory;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SponsorFactory extends Factory
{
    protected $model = Sponsor::class;

    public function definition(): array
    {
        $name = 'Veterinaria '.$this->faker->unique()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'category' => SponsorCategory::Veterinary,
            'description' => $this->faker->sentence(),
            'website_url' => 'https://'.$this->faker->domainName(),
            'whatsapp_url' => null,
            'contact_name' => $this->faker->name(),
            'contact_email' => $this->faker->unique()->safeEmail(),
            'contact_phone' => '+5491100000000',
            'verification_status' => SponsorVerificationStatus::Pending,
            'status' => SponsorStatus::Draft,
            'verified_at' => null,
            'verified_by' => null,
        ];
    }

    /**
     * A sponsor that may actually be served: verified and active.
     */
    public function servable(): static
    {
        return $this->state(fn (): array => [
            'status' => SponsorStatus::Active,
            'verification_status' => SponsorVerificationStatus::Verified,
            'verified_at' => now()->subDay(),
        ]);
    }

    public function suspended(): static
    {
        return $this->servable()->state(fn (): array => [
            'status' => SponsorStatus::Suspended,
            'suspension_reason' => 'Contenido en revisión',
        ]);
    }
}
