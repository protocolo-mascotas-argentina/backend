<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShowCaseBriefingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage posts') === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'casos' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'casos.required' => 'Pegá al menos una referencia, por ejemplo MMN 123.',
            'casos.max' => 'La lista es demasiado larga.',
        ];
    }
}
