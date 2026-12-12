<?php

namespace Database\Factories;

use App\Enums\InstagramPostStatus;
use App\Models\InstagramPost;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstagramPost>
 */
class InstagramPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'status' => InstagramPostStatus::Published,
            'caption' => $this->faker->paragraph(),
            'forced' => false,
            'photos' => 1,
            'media_id' => (string) $this->faker->randomNumber(9),
            'permalink' => 'https://www.instagram.com/p/'.$this->faker->lexify('???????').'/',
            'published_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => InstagramPostStatus::Pending, 'media_id' => null, 'permalink' => null, 'published_at' => null]);
    }

    public function scheduled(?\DateTimeInterface $at = null): static
    {
        return $this->state(['status' => InstagramPostStatus::Scheduled, 'scheduled_for' => $at ?? now()->addDay(), 'media_id' => null, 'permalink' => null, 'published_at' => null]);
    }

    public function dismissed(): static
    {
        return $this->state(['status' => InstagramPostStatus::Dismissed, 'caption' => '', 'photos' => 0, 'media_id' => null, 'permalink' => null, 'published_at' => null]);
    }

    public function failed(): static
    {
        return $this->state(['status' => InstagramPostStatus::Failed, 'media_id' => null, 'permalink' => null, 'published_at' => null, 'error' => 'Instagram API error (400): boom']);
    }
}
