<?php

namespace Database\Factories;

use App\Enums\BannedIdentifierType;
use App\Models\BannedIdentifier;
use App\Services\Bans\BanList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BannedIdentifier>
 */
class BannedIdentifierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();

        return [
            'type' => BannedIdentifierType::Email,
            'value_hash' => BanList::hash(BannedIdentifierType::Email, $email),
            'display' => BanList::mask(BannedIdentifierType::Email, $email),
            'reason' => 'Perfil sospechoso.',
        ];
    }
}
