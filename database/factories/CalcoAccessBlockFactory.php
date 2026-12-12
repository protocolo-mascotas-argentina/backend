<?php

namespace Database\Factories;

use App\Models\CalcoAccessBlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalcoAccessBlock>
 */
class CalcoAccessBlockFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reason' => 'Revendió calcos impresas.',
            'blocked_by' => null,
        ];
    }
}
