<?php

namespace Database\Factories;

use App\Enums\SighterAnswer;
use App\Models\QuickSightseeing;
use App\Models\SighterVerdict;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SighterVerdict>
 */
class SighterVerdictFactory extends Factory
{
    /**
     * The pair has no factory: pass `pet_sightseeing_id` explicitly.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quick_sightseeing_id' => QuickSightseeing::factory(),
            'user_id' => User::factory(),
            'answer' => SighterAnswer::ThisIsIt,
            'shares_contact' => false,
        ];
    }

    public function sharingContact(): static
    {
        return $this->state(fn (array $attributes): array => ['shares_contact' => true]);
    }

    public function notIt(): static
    {
        return $this->state(fn (array $attributes): array => ['answer' => SighterAnswer::NotIt]);
    }
}
