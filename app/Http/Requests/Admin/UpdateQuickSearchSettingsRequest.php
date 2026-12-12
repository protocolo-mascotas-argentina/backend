<?php

namespace App\Http\Requests\Admin;

use App\Settings\QuickSearchSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Who sees "Búsqueda rápida" and how its ranking weighs each signal.
 */
class UpdateQuickSearchSettingsRequest extends FormRequest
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
        $weight = ['required', 'integer', 'min:0', 'max:100'];

        return [
            'audience' => ['required', Rule::in([QuickSearchSettings::AUDIENCE_STAFF, QuickSearchSettings::AUDIENCE_VERIFIED])],
            'weight_attributes' => $weight,
            'weight_text' => $weight,
            'weight_distance' => $weight,
            'weight_recency' => $weight,
            'weight_photo' => $weight,
            'weight_accessories' => $weight,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'audience' => 'audiencia',
            'weight_attributes' => 'peso de rasgos',
            'weight_text' => 'peso de texto',
            'weight_distance' => 'peso de distancia',
            'weight_recency' => 'peso de cercanía en el tiempo',
            'weight_photo' => 'peso de foto',
            'weight_accessories' => 'peso de accesorios',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'audience.in' => 'Elegí una audiencia válida.',
        ];
    }
}
