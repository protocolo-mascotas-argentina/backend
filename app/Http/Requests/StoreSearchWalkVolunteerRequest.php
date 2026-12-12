<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSearchWalkVolunteerRequest extends FormRequest
{
    /**
     * Any verified account may walk; the route already requires both.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'zone' => 'required|string|max:120',
            'city' => 'required|string|max:120',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s()-]{6,30}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'zone.required' => 'Contanos tu barrio o una esquina cercana.',
            'city.required' => 'Contanos tu localidad.',
            'phone.regex' => 'Revisá el teléfono: solo números, espacios y +.',
        ];
    }
}
