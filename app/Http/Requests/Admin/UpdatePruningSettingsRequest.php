<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePruningSettingsRequest extends FormRequest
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
        return [
            'enabled' => ['required', 'boolean'],
            'seen_after_days' => ['required', 'integer', 'min:30', 'max:3650'],
            'daily_limit' => ['required', 'integer', 'min:1', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'archivado automático',
            'seen_after_days' => 'días sin actividad (avistados)',
            'daily_limit' => 'tope diario',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seen_after_days.min' => 'No menos de :min días: un avistamiento reciente todavía puede servir.',
        ];
    }
}
