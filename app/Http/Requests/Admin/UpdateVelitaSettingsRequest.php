<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVelitaSettingsRequest extends FormRequest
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
            'burn_hours' => ['required', 'integer', 'min:1', 'max:336'],
            'cooldown_hours' => ['required', 'integer', 'min:1', 'max:336'],
            'bump_hours' => ['required', 'integer', 'min:1', 'max:336'],
            'network_enabled' => ['sometimes', 'boolean'],
            'network_threshold' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'network_bump_hours' => ['sometimes', 'integer', 'min:1', 'max:336'],
            'network_burn_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'velitas encendidas',
            'burn_hours' => 'duración de cada velita',
            'cooldown_hours' => 'espera entre velitas',
            'bump_hours' => 'espera entre subidas en el muro',
            'network_enabled' => 'velitas de la red',
            'network_threshold' => 'teléfonos nuevos para subir el caso',
            'network_bump_hours' => 'espera entre subidas por la red',
            'network_burn_hours' => 'duración de cada velita de la red',
        ];
    }
}
