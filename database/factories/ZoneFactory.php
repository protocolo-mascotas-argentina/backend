<?php

namespace Database\Factories;

use App\Models\Zone;
use App\Utils\Enums\ZoneType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ZoneFactory extends Factory
{
    protected $model = Zone::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->city();

        return [
            'parent_id' => null,
            'type' => ZoneType::Locality,
            'name' => $name,
            'slug' => Zone::normalizeSlug($name).'-'.Str::lower(Str::random(4)),
            'is_active' => true,
        ];
    }

    public function named(string $name): static
    {
        return $this->state(fn (): array => [
            'name' => $name,
            'slug' => Zone::normalizeSlug($name),
        ]);
    }

    public function ofType(ZoneType $type): static
    {
        return $this->state(fn (): array => ['type' => $type]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
