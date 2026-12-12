<?php

namespace Database\Factories;

use App\Models\LostPet;
use App\Models\PostCheckin;
use App\Utils\Enums\PostCheckinAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostCheckin>
 */
class PostCheckinFactory extends Factory
{
    protected $model = PostCheckin::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_type' => LostPet::class,
            'post_id' => LostPet::factory(),
            'email' => fake()->safeEmail(),
            'name' => fake()->name(),
            'expires_at' => now()->addDays(30),
            'sent_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'sent_at' => now(),
            'answer' => null,
            'responded_at' => null,
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function answered(PostCheckinAnswer $answer = PostCheckinAnswer::StillOpen): static
    {
        return $this->state(fn (): array => [
            'answer' => $answer,
            'responded_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subDay(),
            'answer' => null,
            'responded_at' => null,
        ]);
    }
}
