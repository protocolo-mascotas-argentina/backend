<?php

namespace Database\Seeders;

use App\Models\Background;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

class BackgroundSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dogCount = 20;
        $catCount = 12;

        // Dogs...
        for ($i = 1; $i <= $dogCount; $i++) {
            Background::updateOrCreate([
                'species' => Species::DOG->value,
                'filename' => (string) $i,
            ], [
                'name' => (string) $i,
                'collection' => 'natural',
            ]);
        }

        // Cats...
        for ($i = 1; $i <= $catCount; $i++) {
            Background::updateOrCreate([
                'species' => Species::CAT->value,
                'filename' => (string) $i,
            ], [
                'name' => (string) $i,
                'collection' => 'natural',
            ]);
        }
    }
}
