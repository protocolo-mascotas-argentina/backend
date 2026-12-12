<?php

namespace App\Http\Requests\Admin;

use App\Enums\BannedIdentifierType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBannedIdentifierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ban users') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(BannedIdentifierType::class)],
            'value' => ['required', 'string', 'max:255', Rule::when($this->input('type') === BannedIdentifierType::Email->value, ['email'])],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Elegí qué querés bloquear.',
            'value.required' => 'Escribí el email o el id a bloquear.',
            'value.email' => 'Ese email no es válido.',
            'reason.required' => 'Indicá el motivo del bloqueo.',
        ];
    }
}
