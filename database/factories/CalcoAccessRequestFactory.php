<?php

namespace Database\Factories;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoPlacement;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalcoAccessRequest>
 */
class CalcoAccessRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => CalcoAccessRequestStatus::Pending,
            'quantity' => 20,
            'city' => 'Mar del Plata',
            'province' => 'Buenos Aires',
            'placements' => [CalcoPlacement::Veterinary->value, CalcoPlacement::Car->value],
            'print_shop' => null,
            'reason' => fake()->sentence(),
        ];
    }

    public function approved(?int $days = 90): static
    {
        return $this->state(fn (): array => [
            'status' => CalcoAccessRequestStatus::Approved,
            'reviewed_at' => now(),
            'approved_until' => now()->addDays($days),
        ]);
    }

    public function rejected(string $note = 'No pudimos verificar el pedido.'): static
    {
        return $this->state(fn (): array => [
            'status' => CalcoAccessRequestStatus::Rejected,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);
    }

    /**
     * Ask for these models; approved requests get them approved too.
     *
     * @param  iterable<int, CalcoModel>  $models
     */
    public function forModels(iterable $models): static
    {
        return $this->afterCreating(function (CalcoAccessRequest $request) use ($models): void {
            foreach ($models as $model) {
                $request->models()->attach($model->id, [
                    'requested' => true,
                    'approved' => $request->status === CalcoAccessRequestStatus::Approved,
                ]);
            }
        });
    }
}
