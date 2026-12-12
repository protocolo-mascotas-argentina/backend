<?php

namespace Database\Factories;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Models\FormFunnelEvent;
use App\Utils\Enums\FormType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FormFunnelEvent>
 */
class FormFunnelEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => date('Ymd').'-LD-'.Str::random(20),
            'form_type' => FormType::LOST_DOG,
            'variant' => FormFunnelVariant::Wizard,
            'user_id' => null,
            'stage' => FormFunnelStage::Opened,
            'step' => '',
            'field' => '',
            'occurred_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
        ];
    }

    public function forEvent(string $eventId, FormType $formType = FormType::LOST_DOG): static
    {
        return $this->state(fn () => ['event_id' => $eventId, 'form_type' => $formType]);
    }

    public function stepReached(string $step): static
    {
        return $this->state(fn () => ['stage' => FormFunnelStage::StepReached, 'step' => $step]);
    }

    public function stepBlocked(string $step, string $field): static
    {
        return $this->state(fn () => ['stage' => FormFunnelStage::StepBlocked, 'step' => $step, 'field' => $field]);
    }

    public function resumed(): static
    {
        return $this->state(fn () => ['stage' => FormFunnelStage::Resumed]);
    }

    public function quick(): static
    {
        return $this->state(fn () => ['variant' => FormFunnelVariant::Quick]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => ['stage' => FormFunnelStage::Submitted]);
    }
}
