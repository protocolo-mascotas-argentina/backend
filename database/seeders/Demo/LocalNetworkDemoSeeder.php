<?php

namespace Database\Seeders\Demo;

use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\LocalNetworkInviteStatus;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalNetworkDemoSeeder extends Seeder
{
    private const CENTER_LAT = -34.6037;

    private const CENTER_LNG = -58.3816;

    public function run(): void
    {
        $this->call(RolesPermissionsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'redlocal-admin@misionmascota.test'],
            [
                'name' => 'Red Local Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );
        $admin->assignRole('admin');

        $network = LocalNetwork::firstOrCreate(
            ['name' => 'Red Local Centro (Demo)'],
            [
                'description' => 'Red de colaboración vecinal de demostración en el microcentro porteño.',
                'area_label' => 'Centro, CABA',
                'center_lat' => self::CENTER_LAT,
                'center_lng' => self::CENTER_LNG,
                'radius_km' => 10,
                'status' => LocalNetworkStatus::Forming,
                'created_by' => $admin->id,
            ],
        );

        $nearby = [
            ['name' => 'Vecina Ana', 'type' => 'lost', 'pet' => 'Rocky', 'dlat' => 0.010, 'dlng' => 0.008],
            ['name' => 'Vecino Beto', 'type' => 'found', 'pet' => 'Luna', 'dlat' => -0.012, 'dlng' => 0.015],
            ['name' => 'Vecina Carla', 'type' => 'lost', 'pet' => 'Toby', 'dlat' => 0.020, 'dlng' => -0.010],
            ['name' => 'Vecino Diego', 'type' => 'found', 'pet' => 'Mia', 'dlat' => -0.018, 'dlng' => -0.020],
            ['name' => 'Vecina Elena', 'type' => 'lost', 'pet' => 'Zeus', 'dlat' => 0.028, 'dlng' => 0.025],
        ];

        foreach ($nearby as $i => $data) {
            $owner = User::firstOrCreate(
                ['email' => 'vecino'.($i + 1).'-demo@misionmascota.test'],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            $location = Location::factory()->create([
                'title' => 'Zona '.$data['name'],
                'lat' => self::CENTER_LAT + $data['dlat'],
                'lng' => self::CENTER_LNG + $data['dlng'],
            ]);

            $pet = Pet::factory()->create(['name' => $data['pet']]);

            $attributes = [
                'user_id' => $owner->id,
                'location_id' => $location->id,
                'status' => PostStatus::ACTIVE->value,
                'petable_type' => Pet::class,
                'petable_id' => $pet->id,
            ];

            if ($data['type'] === 'lost') {
                LostPet::factory()->create($attributes);
            } else {
                FoundPet::factory()->create($attributes);
            }
        }

        $invite = $network->invites()->firstOrCreate(
            ['email' => 'vecino-invitado-demo@misionmascota.test'],
            [
                'name' => 'Vecino Invitado',
                'status' => LocalNetworkInviteStatus::Pending,
                'invited_by' => $admin->id,
                'sent_at' => now(),
                'expires_at' => now()->addDays(14),
            ],
        );

        $this->command->info('==== Red Local demo lista ====');
        $this->command->info('Admin login:  redlocal-admin@misionmascota.test / password');
        $this->command->info('Panel red:    '.route('admin.local-networks.show', $network));
        $this->command->info('Invitación (link firmado):');
        $this->command->info($invite->signedUrl());
        $this->command->info('Vecinos demo (candidatos): vecino1-demo@… a vecino5-demo@… / password');
    }
}
