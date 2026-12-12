<?php

namespace Database\Factories;

use App\Enums\ConversationKind;
use App\Models\Conversation;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => ConversationKind::Post,
            'subject_type' => LostPet::class,
            'subject_id' => LostPet::factory(),
            'starter_id' => User::factory(),
            'last_message_at' => now(),
        ];
    }

    public function staff(): static
    {
        return $this->state(fn (): array => [
            'kind' => ConversationKind::Staff,
            'subject_type' => null,
            'subject_id' => null,
        ]);
    }

    public function legacy(): static
    {
        return $this->state(fn (): array => [
            'kind' => ConversationKind::Legacy,
            'starter_id' => null,
        ]);
    }
}
