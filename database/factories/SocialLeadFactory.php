<?php

namespace Database\Factories;

use App\Enums\SocialLeadCertainty;
use App\Enums\SocialLeadSignal;
use App\Models\Pet;
use App\Models\SocialLead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialLead>
 */
class SocialLeadFactory extends Factory
{
    public function definition(): array
    {
        $url = 'https://www.facebook.com/groups/'.fake()->numberBetween(1000, 9999).'/posts/'.fake()->unique()->numberBetween(100000, 999999).'/';

        return [
            'pet_id' => Pet::factory(),
            'url' => $url,
            'url_hash' => hash('sha256', $url),
            'platform' => 'facebook',
            'certainty' => SocialLeadCertainty::Maybe,
            'found_by' => [SocialLeadSignal::Photo->value],
            'photo_score' => 0.8,
            'reports_count' => 1,
        ];
    }

    public function likely(): static
    {
        return $this->state(fn (): array => ['certainty' => SocialLeadCertainty::Likely]);
    }
}
