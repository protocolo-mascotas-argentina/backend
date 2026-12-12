<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePetFeatureSettingsRequest extends FormRequest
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
            'min_confidence' => ['required', 'integer', 'min:1', 'max:10'],
            'max_features' => ['required', 'integer', 'min:1', 'max:12'],
            'max_photos' => ['required', 'integer', 'min:1', 'max:8'],
            'candidate_cap' => ['required', 'integer', 'min:100', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enabled' => 'señas particulares activas',
            'min_confidence' => 'confianza mínima',
            'max_features' => 'máximo de señas por mascota',
            'max_photos' => 'máximo de fotos por extracción',
            'candidate_cap' => 'máximo de candidatos por búsqueda',
        ];
    }
}
