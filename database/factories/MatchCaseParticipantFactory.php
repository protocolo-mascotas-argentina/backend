<?php

namespace Database\Factories;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchCaseParticipant>
 */
class MatchCaseParticipantFactory extends Factory
{
    protected $model = MatchCaseParticipant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'match_case_id' => MatchCase::factory(),
            'role' => MatchCaseRole::Lost,
            'email' => $this->faker->safeEmail(),
            'name' => $this->faker->name(),
            'decision' => MatchCaseDecision::None,
        ];
    }

    public function role(MatchCaseRole $role): static
    {
        return $this->state(fn (): array => ['role' => $role]);
    }

    /**
     * A family with no account: only reachable by email and its private link.
     */
    public function withoutAccount(): static
    {
        return $this->state(fn (): array => ['user_id' => null]);
    }
}
