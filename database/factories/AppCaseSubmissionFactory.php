<?php

namespace Database\Factories;

use App\Models\AppCaseSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<AppCaseSubmission>
 */
class AppCaseSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token_hash' => AppCaseSubmission::hashToken(Str::random(48)),
            'author_key' => rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='),
            'case_id' => strtoupper(Str::ulid()->toBase32()),
            'kind' => AppCaseSubmission::KIND_LOST,
            'email' => fake()->unique()->safeEmail(),
            'code_hash' => Hash::make('123456'),
            'code_expires_at' => now()->addMinutes(30),
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(fn () => ['token_hash' => AppCaseSubmission::hashToken($token)]);
    }

    public function verified(): static
    {
        return $this->state(fn () => ['verified_at' => now(), 'code_hash' => null]);
    }
}
