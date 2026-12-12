<?php

namespace Database\Factories;

use App\Models\SocialGroupSearch;
use App\Models\User;
use App\Utils\Enums\SocialGroupSearchStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialGroupSearch>
 */
class SocialGroupSearchFactory extends Factory
{
    protected $model = SocialGroupSearch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'state' => 'Santa Fe',
            'city' => 'Rosario',
            'neighborhood' => 'Pichincha',
            'species' => null,
            'status' => SocialGroupSearchStatus::QUEUED,
            'candidates_found' => 0,
            'triggered_by' => User::factory(),
        ];
    }

    public function status(SocialGroupSearchStatus $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'finished_at' => $status->isFinished() ? now() : null,
        ]);
    }
}
