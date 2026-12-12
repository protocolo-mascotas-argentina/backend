<?php

namespace Database\Factories;

use App\Models\OutreachPlan;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OutreachPlan>
 */
class OutreachPlanFactory extends Factory
{
    protected $model = OutreachPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
        ];
    }

    public function notified(string $email = 'familia@example.com'): static
    {
        return $this->state(fn (): array => [
            'notified_email' => $email,
            'notified_at' => now(),
        ]);
    }
}
