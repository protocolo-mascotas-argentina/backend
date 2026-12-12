<?php

namespace Database\Factories;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostVelita;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostVelita>
 */
class PostVelitaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_type' => (new LostPet)->getMorphClass(),
            'post_id' => LostPet::factory(),
            'user_id' => User::factory(),
            'lit_at' => now(),
            'burns_out_at' => now()->addHours(48),
        ];
    }

    /**
     * Lit for this post, by this person (the holder when nobody is given).
     */
    public function litFor(LostPet|FoundPet $post, ?User $user = null): static
    {
        return $this->state(fn (): array => [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'user_id' => $user?->id ?? $post->user_id,
        ]);
    }

    /**
     * Lit long enough ago that it already burnt out.
     */
    public function burntOut(int $hoursAgo = 1): static
    {
        return $this->state(fn (): array => [
            'lit_at' => now()->subHours(48 + $hoursAgo),
            'burns_out_at' => now()->subHours($hoursAgo),
        ]);
    }
}
