<?php

namespace Database\Factories;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSource;
use App\Enums\PetFeatureStatus;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Models\User;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetFeature>
 */
class PetFeatureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'region' => PetFeatureRegion::Head,
            'side' => null,
            'text' => fake()->randomElement(['mancha marrón alrededor del ojo', 'oreja con una muesca', 'lunar negro en el hocico']),
            'source' => PetFeatureSource::Photo,
            'status' => PetFeatureStatus::Suggested,
            'confidence' => 8,
        ];
    }

    public function confirmed(?User $reviewer = null): static
    {
        return $this->state(fn (): array => [
            'status' => PetFeatureStatus::Confirmed,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => PetFeatureStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Stored with this embedding, so searches can be tested without a provider.
     *
     * @param  array<int, float|int>  $vector
     */
    public function embedded(array $vector): static
    {
        return $this->state(fn (): array => [
            'model' => 'test-embedding',
            'dimensions' => count($vector),
            'vector' => VectorCodec::encode($vector),
        ]);
    }
}
