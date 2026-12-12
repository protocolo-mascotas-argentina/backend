<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectCalcoAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage calco downloads') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Escribí el motivo: se lo enviamos por email.',
            'note.min' => 'Escribí un motivo un poco más claro.',
        ];
    }
}
