<?php

namespace Database\Factories;

use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\SocialGroup;
use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OutreachTarget>
 */
class OutreachTargetFactory extends Factory
{
    protected $model = OutreachTarget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'outreach_plan_id' => OutreachPlan::factory(),
            'social_group_id' => SocialGroup::factory(),
            'status' => OutreachTargetStatus::PENDING,
            'position' => 1,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => OutreachTargetStatus::PUBLISHED,
            'published_at' => now(),
        ]);
    }
}
