<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMatchCaseAbuseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:10', 'max:1000'],
            'token' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Contanos qué pasó para que podamos ayudarte.',
            'note.min' => 'Necesitamos un poco más de detalle para entender qué pasó.',
            'note.max' => 'El mensaje es demasiado largo.',
        ];
    }
}
