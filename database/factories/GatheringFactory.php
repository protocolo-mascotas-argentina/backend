<?php

namespace Database\Factories;

use App\Models\Gathering;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gathering>
 */
class GatheringFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $zones = [
            'Capital Federal',
            'Buenos Aires - Zona Norte',
            'Buenos Aires - Zona Sur',
            'Buenos Aires - Zona Oeste',
            'Córdoba Capital',
            'Rosario',
            'Mendoza',
            'La Plata',
            'Mar del Plata',
            'San Miguel de Tucumán',
            'Salta',
            'Santa Fe',
            'Neuquén',
            'Bariloche',
        ];

        return [
            'name' => fake()->company().' - Rescate Animal',
            'description' => fake()->paragraph(3),
            'zone' => fake()->randomElement($zones),
            'email' => fake()->optional(0.7)->safeEmail(),
            'whatsapp' => fake()->optional(0.6)->numerify('+549##########'),
            'facebook_url' => fake()->optional(0.5)->url(),
            'instagram_url' => fake()->optional(0.6)->url(),
            'website' => fake()->optional(0.4)->url(),
            'is_verified' => fake()->boolean(30),
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the gathering is verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
        ]);
    }

    /**
     * Indicate that the gathering is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Verified and opted in to share our Instagram posts around a point.
     */
    public function instagramCollaborator(string $handle = 'grupo_rescate', float $lat = -34.6037, float $lng = -58.3816, int $radiusKm = 10): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
            'is_active' => true,
            'instagram_handle' => $handle,
            'instagram_collab_opted_in_at' => now(),
            'instagram_center_lat' => $lat,
            'instagram_center_lng' => $lng,
            'instagram_radius_km' => $radiusKm,
        ]);
    }
}
