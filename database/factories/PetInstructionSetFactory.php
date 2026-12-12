<?php

namespace Database\Factories;

use App\Models\PetInstructionSet;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetInstructionSet>
 */
class PetInstructionSetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_type' => PostType::LOST,
            'species' => Species::DOG,
            'headline' => 'Antes de publicar',
            'subheadline' => $this->faker->sentence(),
            'acceptance_label' => 'Leí y entiendo estas indicaciones.',
            'revision' => 1,
            'enabled' => true,
        ];
    }

    public function forLost(Species $species = Species::DOG): static
    {
        return $this->state(['post_type' => PostType::LOST, 'species' => $species]);
    }

    public function forFound(Species $species = Species::DOG): static
    {
        return $this->state(['post_type' => PostType::FOUND, 'species' => $species]);
    }

    public function disabled(): static
    {
        return $this->state(['enabled' => false]);
    }
}
