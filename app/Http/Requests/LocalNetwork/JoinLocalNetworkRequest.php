<?php

namespace App\Http\Requests\LocalNetwork;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JoinLocalNetworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Signed-in people join with one click; strangers leave a name and an email.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->user() !== null) {
            return [
                'ref' => 'nullable|string|max:16',
            ];
        }

        return [
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'ref' => 'nullable|string|max:16',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Contanos tu nombre.',
            'email.required' => 'Necesitamos un email para avisarte de las misiones.',
            'email.email' => 'Revisá el email: no parece válido.',
            'g-recaptcha-response.required' => 'Confirmá que no sos un robot.',
        ];
    }
}
