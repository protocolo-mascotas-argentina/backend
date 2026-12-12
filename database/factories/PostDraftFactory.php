<?php

namespace Database\Factories;

use App\Models\PostDraft;
use App\Models\User;
use App\Utils\Enums\FormType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PostDraft>
 */
class PostDraftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => date('Ymd').'-LD-'.Str::random(20),
            'form_type' => FormType::LOST_DOG,
            'user_id' => null,
            'payload' => null,
        ];
    }

    public function ofType(FormType $formType): static
    {
        return $this->state(fn () => [
            'form_type' => $formType,
            'event_id' => date('Ymd').'-'.$formType->value.'-'.Str::random(20),
        ]);
    }

    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function filled(array $payload = []): static
    {
        return $this->state(fn () => ['payload' => $payload + [
            'pet_name' => 'Toby',
            'pet_gender' => 'M',
            'day' => (int) date('j'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'collar' => 'N',
            'contact_phone' => '2214567890',
            'uploaded_photos' => [],
        ]]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => ['submitted_at' => now()]);
    }
}
