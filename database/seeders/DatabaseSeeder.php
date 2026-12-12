<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesPermissionsSeeder::class,
            InstagramAccountsSeeder::class,
            BookletsSeeder::class,
            PlacementSeeder::class,
            JourneyStepsSeeder::class,
            PetInstructionsSeeder::class,
            CalcoModelsSeeder::class,
            // DogBreedsSeeder::class, // Breeds is insert only
        ]);

        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
