<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CredentialMessageRequest extends FormRequest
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
            'finder_name' => 'nullable|string|max:120',
            'finder_phone' => 'nullable|string|max:40',
            'message' => 'required|string|min:5|max:1000',
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Escribí un mensaje para la familia.',
            'message.min' => 'Contale un poco más a la familia: dónde está la mascota, cómo ubicarte.',
        ];
    }
}
