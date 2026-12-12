<?php

namespace Database\Seeders;

use App\Models\Breed;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

class CatBreedsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $breeds = [
            ['species' => Species::CAT->value, 'name' => '(Mestizo)', 'popularity' => 10, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Siames', 'popularity' => 9, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Persa', 'popularity' => 8, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Maine Coon', 'popularity' => 7, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Bengala', 'popularity' => 6, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Azul Ruso', 'popularity' => 5, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Siberiano', 'popularity' => 5, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Exótico de Pelo Corto', 'popularity' => 4, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'Ragdoll', 'popularity' => 4, 'enabled' => true],
            ['species' => Species::CAT->value, 'name' => 'British Shorthair', 'popularity' => 3, 'enabled' => true],
        ];

        foreach ($breeds as $breed) {
            Breed::create($breed);
        }
    }
}
