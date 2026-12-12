<?php

namespace Database\Factories;

use App\Models\PhoneReport;
use App\Models\User;
use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PhoneReport>
 */
class PhoneReportFactory extends Factory
{
    protected $model = PhoneReport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $phoneRaw = $this->faker->numerify('11########');
        $phoneNormalized = PhoneReport::normalizePhone($phoneRaw);

        return [
            'user_id' => User::factory(),
            'phone_raw' => $phoneRaw,
            'phone_normalized' => $phoneNormalized,
            'reason' => $this->faker->randomElement(PhoneReportReason::cases()),
            'channel' => $this->faker->optional()->randomElement(PhoneReportChannel::cases()),
            'call_datetime' => $this->faker->optional()->dateTimeBetween('-30 days', 'now'),
            'description' => $this->faker->paragraph(3),
        ];
    }

    public function withPhone(string $phone): static
    {
        return $this->state(fn () => [
            'phone_raw' => $phone,
            'phone_normalized' => PhoneReport::normalizePhone($phone),
        ]);
    }

    public function reason(PhoneReportReason $reason): static
    {
        return $this->state(fn () => [
            'reason' => $reason,
        ]);
    }
}
