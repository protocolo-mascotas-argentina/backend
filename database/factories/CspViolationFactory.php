<?php

namespace Database\Factories;

use App\Models\CspViolation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CspViolation>
 */
class CspViolationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lastSeenAt = now()->subMinutes(fake()->numberBetween(1, 600));

        return [
            'fingerprint' => sha1(fake()->unique()->uuid()),
            'directive' => 'script-src-attr',
            'blocked_uri' => 'inline',
            'document_path' => '/perdidos',
            'source_file' => null,
            'line_number' => fake()->numberBetween(1, 400),
            'sample' => 'this.form.submit()',
            'disposition' => 'report',
            'hits' => 1,
            'first_seen_at' => $lastSeenAt->copy()->subDay(),
            'last_seen_at' => $lastSeenAt,
        ];
    }

    public function directive(string $directive): static
    {
        return $this->state(fn () => ['directive' => $directive]);
    }
}
