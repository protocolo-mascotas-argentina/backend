<?php

namespace App\Http\Requests\PhotoLookup;

use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What a guest fills before being asked to sign up. No photos travel here: the
 * guest only previews them in the browser and picks them again once logged in.
 */
class DraftPhotoLookupRequest extends FormRequest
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
            'species' => ['required', Rule::in([Species::DOG->value, Species::CAT->value])],
            'gender' => ['required', Rule::in([Gender::MALE->value, Gender::FEMALE->value])],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.required' => 'Elegí si es un perro o un gato.',
            'species.in' => 'Elegí si es un perro o un gato.',
            'gender.required' => 'Elegí el sexo de la mascota.',
            'gender.in' => 'Elegí el sexo de la mascota.',
            'description.max' => 'La descripción puede tener hasta 2000 caracteres.',
        ];
    }

    /**
     * @return array{species: string, gender: string, description: ?string}
     */
    public function draft(): array
    {
        return [
            'species' => (string) $this->input('species'),
            'gender' => (string) $this->input('gender'),
            'description' => $this->filled('description') ? (string) $this->input('description') : null,
        ];
    }
}
