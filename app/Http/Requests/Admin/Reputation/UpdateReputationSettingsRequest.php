<?php

namespace App\Http\Requests\Admin\Reputation;

use App\Enums\ReputationSignal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReputationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'bronze_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'silver_score' => ['required', 'integer', 'gt:bronze_score', 'max:1000'],
            'restricted_score' => ['required', 'integer', 'min:-1000', 'max:-1'],
            'silver_min_account_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'positive_months' => ['required', 'integer', 'min:1', 'max:120'],
            'negative_months' => ['required', 'integer', 'min:1', 'max:120'],
            'community_active_months' => ['required', 'integer', 'min:1', 'max:60'],
            'blocked_by_threshold' => ['required', 'integer', 'min:2', 'max:100'],
            'blocked_by_days' => ['required', 'integer', 'min:1', 'max:365'],
            'weights' => ['array'],
        ];

        foreach (ReputationSignal::cases() as $signal) {
            if ($signal->hasCustomWeight()) {
                continue;
            }

            $rules["weights.{$signal->value}"] = $signal->isNegative()
                ? ['nullable', 'integer', 'min:-100', 'max:0']
                : ['nullable', 'integer', 'min:0', 'max:100'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'silver_score.gt' => 'El puntaje de plata tiene que ser mayor que el de bronce.',
            'restricted_score.max' => 'El umbral de restricción tiene que ser negativo.',
        ];
    }
}
