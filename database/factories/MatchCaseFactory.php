<?php

namespace Database\Factories;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchCase>
 */
class MatchCaseFactory extends Factory
{
    protected $model = MatchCase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lost_pet_id' => LostPet::factory(),
            'found_pet_id' => FoundPet::factory(),
            'state' => MatchCaseState::Pending,
            'match_percent' => $this->faker->numberBetween(80, 100),
            'score' => $this->faker->numberBetween(600, 1200),
            'distance' => $this->faker->numberBetween(0, 30),
            'whitelisted_at' => now(),
            'whitelist_source' => 'auto',
            'notified_at' => now(),
            'expires_at' => now()->addDays((int) config('biz.match_cases.expiry_days', 14)),
        ];
    }

    public function inState(MatchCaseState $state): static
    {
        return $this->state(fn (): array => ['state' => $state]);
    }

    /**
     * Both sides as registered families, which is the common case in tests.
     */
    public function withParticipants(): static
    {
        return $this->afterCreating(function (MatchCase $matchCase): void {
            foreach ([MatchCaseRole::Lost, MatchCaseRole::Found] as $role) {
                $post = $role === MatchCaseRole::Lost ? $matchCase->lostPet : $matchCase->foundPet;

                $matchCase->participants()->create([
                    'role' => $role,
                    'user_id' => $post?->user_id,
                    'contact_id' => $post?->contact_id,
                    'email' => $post?->user?->email ?? $post?->contact?->email,
                    'name' => $post?->user?->name ?? $post?->contact?->fullname,
                ]);
            }
        });
    }
}
