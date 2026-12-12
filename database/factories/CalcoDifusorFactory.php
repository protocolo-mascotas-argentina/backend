<?php

namespace Database\Factories;

use App\Models\CalcoDifusor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalcoDifusor>
 */
class CalcoDifusorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'zone' => 'Villa Crespo',
            'city' => 'CABA',
            'province' => 'Ciudad Autónoma de Buenos Aires',
            'phone' => null,
            'needs_calcos' => false,
        ];
    }
}
