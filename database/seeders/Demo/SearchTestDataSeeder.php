<?php

namespace Database\Seeders\Demo;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

class SearchTestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating test user...');
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        $this->command->info('Creating lost dogs...');
        $this->createLostDog($user, 'Bobby', 'Buenos Aires', 'Buenos Aires', -34.6037, -58.3816, Gender::MALE);
        $this->createLostDog($user, 'Max', 'Palermo', 'Ciudad Autónoma de Buenos Aires', -34.5889, -58.4199, Gender::MALE);
        $this->createLostDog($user, 'Luna', 'Recoleta', 'Ciudad Autónoma de Buenos Aires', -34.5875, -58.3974, Gender::FEMALE);
        $this->createLostDog($user, 'Rocky', 'Belgrano', 'Ciudad Autónoma de Buenos Aires', -34.5633, -58.4514, Gender::MALE);

        $this->command->info('Creating found dogs...');
        $this->createFoundDog($user, 'Perro encontrado en Caballito', 'Caballito', 'Ciudad Autónoma de Buenos Aires', -34.6178, -58.4395, Gender::MALE);
        $this->createFoundDog($user, 'Perrita encontrada en Flores', 'Flores', 'Ciudad Autónoma de Buenos Aires', -34.6281, -58.4658, Gender::FEMALE);

        $this->command->info('Creating lost cats...');
        $this->createLostCat($user, 'Michi', 'Villa Urquiza', 'Ciudad Autónoma de Buenos Aires', -34.5717, -58.4854, Gender::MALE);
        $this->createLostCat($user, 'Garfield', 'Nuñez', 'Ciudad Autónoma de Buenos Aires', -34.5439, -58.4631, Gender::MALE);
        $this->createLostCat($user, 'Mia', 'Colegiales', 'Ciudad Autónoma de Buenos Aires', -34.5738, -58.4496, Gender::FEMALE);

        $this->command->info('Creating found cats...');
        $this->createFoundCat($user, 'Gato encontrado en Almagro', 'Almagro', 'Ciudad Autónoma de Buenos Aires', -34.6097, -58.4190, Gender::MALE);

        $this->command->info('Creating seen pets...');
        $this->createSeenDog($user, 'Perro visto en Constitución', 'Constitución', 'Ciudad Autónoma de Buenos Aires', -34.6274, -58.3817, Gender::MALE);
        $this->createSeenCat($user, 'Gato visto en San Telmo', 'San Telmo', 'Ciudad Autónoma de Buenos Aires', -34.6214, -58.3724, Gender::FEMALE);

        $this->command->info('✓ Test data created successfully!');
        $this->command->info('You can now test the search at: http://localhost/buscar');
    }

    private function createLostDog(User $user, string $name, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'size' => rand(2, 4),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $name,
            'lost_at' => now()->subDays(rand(1, 5)),
        ]);
    }

    private function createFoundDog(User $user, string $name, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'size' => rand(2, 4),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $name,
            'found_at' => now()->subDays(rand(1, 5)),
        ]);
    }

    private function createLostCat(User $user, string $name, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'size' => rand(1, 3),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $name,
            'lost_at' => now()->subDays(rand(1, 5)),
        ]);
    }

    private function createFoundCat(User $user, string $name, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'size' => rand(1, 3),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $name,
            'found_at' => now()->subDays(rand(1, 5)),
        ]);
    }

    private function createSeenDog(User $user, string $description, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'size' => rand(2, 4),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::DOG->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $description,
            'seen_at' => now()->subDays(rand(1, 3)),
        ]);
    }

    private function createSeenCat(User $user, string $description, string $city, string $state, float $lat, float $lng, Gender $gender): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'size' => rand(1, 3),
            'coat_length' => rand(1, 3),
            'coat_color_1' => $this->randomColor(),
        ]);

        $location = Location::factory()->create([
            'city' => $city,
            'state' => $state,
            'country' => 'Argentina',
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $contact = Contact::factory()->create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $user->email,
        ]);

        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $user->id,
            'species' => Species::CAT->value,
            'gender' => $gender->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => $description,
            'seen_at' => now()->subDays(rand(1, 3)),
        ]);
    }

    private function randomColor(): string
    {
        $colors = [
            '#000000', // Black
            '#FFFFFF', // White
            '#8B4513', // Brown
            '#D2691E', // Chocolate
            '#F4A460', // Sandy Brown
            '#FFD700', // Golden
            '#808080', // Gray
            '#C0C0C0', // Silver
        ];

        return $colors[array_rand($colors)];
    }
}
