<?php

namespace Database\Factories;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Models\User;
use App\Models\UserIntake;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserIntake>
 */
class UserIntakeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'intents' => [UserIntent::Curious->value],
            'identity' => UserIdentity::Individual,
            'answered_at' => now(),
            'snooze_count' => 0,
        ];
    }

    public function unanswered(): static
    {
        return $this->state(fn (): array => [
            'intents' => null,
            'identity' => null,
            'answered_at' => null,
        ]);
    }

    public function business(UserIdentity $identity = UserIdentity::Veterinary): static
    {
        return $this->state(fn (): array => [
            'identity' => $identity,
            'business_name' => fake()->company(),
            'business_locality' => fake()->city(),
            'business_contact' => '11 5555 0000',
        ]);
    }

    /**
     * @param  list<UserIntent>  $intents
     */
    public function intending(array $intents): static
    {
        return $this->state(fn (): array => [
            'intents' => array_map(fn (UserIntent $intent): string => $intent->value, $intents),
        ]);
    }
}
