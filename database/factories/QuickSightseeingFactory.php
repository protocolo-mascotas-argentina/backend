<?php

namespace Database\Factories;

use App\Enums\SightingReview;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Utils\Enums\Gender;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<QuickSightseeing>
 */
class QuickSightseeingFactory extends Factory
{
    protected $model = QuickSightseeing::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seen_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'description' => $this->faker->sentence,
            'species' => $this->faker->randomElement(['dog', 'cat']),
            'gender' => $this->faker->randomElement([Gender::MALE->value, Gender::FEMALE->value, Gender::UNDETERMINED->value]),
            'visibility' => SightseeingVisibility::Auth,
            'form_submission_id' => FormSubmission::factory(),
        ];
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => SightseeingVisibility::Public,
        ]);
    }

    public function authOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => SightseeingVisibility::Auth,
        ]);
    }

    /**
     * Sent from the phone app and waiting in the review window.
     */
    public function pendingReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => SightseeingVisibility::Admin,
            'review_status' => SightingReview::Pending,
            'app_author_key' => str_repeat('A', 43),
            'app_case_id' => '01J'.Str::upper(Str::random(23)),
        ]);
    }

    public function adminOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => SightseeingVisibility::Admin,
        ]);
    }
}
