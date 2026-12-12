<?php

namespace Database\Factories;

use App\Enums\NewsletterAudience;
use App\Enums\NewsletterSubscriptionStatus;
use App\Models\NewsletterSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscription>
 */
class NewsletterSubscriptionFactory extends Factory
{
    protected $model = NewsletterSubscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'audience' => NewsletterAudience::Family,
            'status' => NewsletterSubscriptionStatus::Pending,
            'consented_at' => now(),
            'consent_ip' => fake()->ipv4(),
            'consent_user_agent' => fake()->userAgent(),
            'consent_source' => 'profile_preferences',
            'consent_version' => '2026-08-17',
            'consent_text' => 'Acepto recibir el boletín.',
            'confirmation_sent_at' => now(),
        ];
    }

    public function subscribed(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsletterSubscriptionStatus::Subscribed,
            'confirmed_at' => now(),
            'unsubscribed_at' => null,
        ]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsletterSubscriptionStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ]);
    }

    public function forAudience(NewsletterAudience $audience): static
    {
        return $this->state(fn (): array => ['audience' => $audience]);
    }
}
