<?php

namespace Database\Seeders;

use App\Models\InstagramAccount;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

/**
 * Demo accounts for local development. Each instance curates its real list of
 * difusión accounts from the admin, so production is never seeded from here.
 */
class InstagramAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        InstagramAccount::updateOrCreate([
            'handle' => 'demo.difusion.perdidos',
        ], [
            'name' => 'Difusión Perdidos (demo)',
            'description' => 'Cuenta de ejemplo: difusión de mascotas perdidas y encontradas.',
            'relevance' => 1000,
            'species' => Species::ANY->value,
            'verified_at' => '2024-01-01',
        ]);
        InstagramAccount::updateOrCreate([
            'handle' => 'demo.perros.zona',
        ], [
            'name' => 'Perros de la Zona (demo)',
            'description' => 'Cuenta de ejemplo: perros perdidos y en adopción.',
            'relevance' => 500,
            'species' => Species::DOG->value,
        ]);
    }
}
