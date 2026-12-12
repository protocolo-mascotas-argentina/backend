<?php

namespace App\Http\Requests\Admin\Reputation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VoidReputationEventRequest extends FormRequest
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
            'void_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'void_reason.required' => 'Escribí por qué se anula.',
        ];
    }
}
