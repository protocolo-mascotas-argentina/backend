<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMatchingShowcaseRequest extends FormRequest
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
            'published' => 'sometimes|boolean',
            'owner_consulted' => 'sometimes|boolean',
            'position' => 'sometimes|integer|min:0|max:999',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'position.integer' => 'El orden tiene que ser un número.',
            'position.min' => 'El orden no puede ser negativo.',
            'position.max' => 'El orden puede ser hasta 999.',
        ];
    }
}
