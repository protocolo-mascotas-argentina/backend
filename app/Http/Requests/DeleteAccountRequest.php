<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
            'confirm_phrase' => ['required', 'string', Rule::in(['ELIMINAR'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Por favor, contanos el motivo de la eliminación.',
            'reason.min' => 'El motivo debe tener al menos 20 caracteres.',
            'reason.max' => 'El motivo no puede superar los 2000 caracteres.',
            'confirm_phrase.required' => 'Debés escribir ELIMINAR para confirmar.',
            'confirm_phrase.in' => 'Debés escribir exactamente ELIMINAR para confirmar.',
        ];
    }
}
