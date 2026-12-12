<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\NotBannedEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnverifiedEmailRequest extends FormRequest
{
    /**
     * Normalise before validating so "Juan@Gmail.com" is a fix, not an error.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /**
     * Same address rules as the profile form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id), new NotBannedEmail('cambio de email', $this->user()->email)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Escribí tu dirección de email.',
            'email.email' => 'Esa dirección de email no es válida.',
            'email.unique' => 'Ese email ya tiene una cuenta. Si es tuya, cerrá sesión e ingresá con ella.',
        ];
    }
}
