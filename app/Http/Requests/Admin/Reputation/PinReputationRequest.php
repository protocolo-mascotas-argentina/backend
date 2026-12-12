<?php

namespace App\Http\Requests\Admin\Reputation;

use App\Enums\ReputationLevel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PinReputationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage reputation') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'level' => ['required', Rule::enum(ReputationLevel::class)],
            'pin_reason' => ['required', 'string', 'min:3', 'max:500'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin_reason.required' => 'Escribí por qué se fija el nivel.',
            'expires_at.after' => 'La fecha de vencimiento tiene que ser futura.',
        ];
    }
}
