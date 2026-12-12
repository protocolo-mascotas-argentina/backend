<?php

namespace Database\Factories;

use App\Enums\PhotoLookupStatus;
use App\Models\PhotoLookup;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PhotoLookup>
 */
class PhotoLookupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'species' => Species::DOG,
            'gender' => fake()->randomElement([Gender::MALE, Gender::FEMALE]),
            'description' => fake()->optional()->sentence(),
            'status' => PhotoLookupStatus::Queued,
            'images' => [],
        ];
    }

    /**
     * A search that ran and used up part of the allowance.
     *
     * @param  array<int, array{kind: string, post_id: int, pet_id: int, score: float}>  $results
     */
    public function completed(array $results = []): static
    {
        return $this->state(fn (): array => [
            'status' => PhotoLookupStatus::Completed,
            'results' => $results,
            'results_count' => count($results),
            'completed_at' => now(),
        ]);
    }

    /**
     * A search the browser extension's free daily credits paid for.
     */
    public function viaExtensionCredits(): static
    {
        return $this->state(fn (): array => ['free_allowance' => ExtensionAllowance::KEY]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => PhotoLookupStatus::Failed,
            'error' => 'Provider error',
            'completed_at' => now(),
        ]);
    }
}
