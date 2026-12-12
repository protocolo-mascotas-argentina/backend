<?php

namespace Database\Seeders\Demo;

use App\Models\LostPet;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LostPetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LostPet::updateOrCreate([
            'token' => 'bs2qytplb03u2bnuqlff52dtvuqdlmeu',
        ], [
            'species' => 'D',
            'gender' => 'M',
            'pet_name' => 'Tony',
            'lost_at' => Carbon::parse('30-12-2023 23:00'),
            'reported_at' => Carbon::now(),
            'contact_id' => null,
            'location_id' => null,
            'additional_notes' => 'extra',
            'petable_id' => null,
            'petable_type' => null,
        ]);
    }
}
