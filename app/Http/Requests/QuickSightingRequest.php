<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class QuickSightingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_id' => 'required|string|min:32|max:32',
            'pet_gender' => 'required|in:F,M,U',
            'pet_species' => 'required|in:DOG,CAT',
            'description' => 'required|string|min:10|max:1000',
            'gps_latitude' => 'nullable|numeric|between:-90,90',
            'gps_longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy' => 'nullable|numeric',
            'manual_location' => 'nullable|string|min:15|max:500',
            'pet_injured' => 'nullable|boolean',
            'can_hold_soon' => 'nullable|boolean',
            'holder_name' => 'required_if:can_hold_soon,1|nullable|string|max:80',
            'holder_phone' => ['required_if:can_hold_soon,1', 'nullable', 'string', 'max:32', 'regex:/^\+?[\d\s().-]{8,}$/'],
            'photos' => 'required|array|min:2|max:5',
            'photos.*' => 'required|file|image|mimes:jpeg,jpg,png,webp|max:10240',
        ];
    }

    public function messages()
    {
        return [
            'photos.required' => 'Se requieren al menos 2 fotos.',
            'photos.min' => 'Se requieren al menos 2 fotos.',
            'photos.*.required' => 'Cada foto es requerida.',
            'photos.*.image' => 'Los archivos deben ser imágenes.',
            'photos.*.max' => 'Cada foto no puede superar los 10MB.',
            'description.required' => 'La descripción es necesaria.',
            'description.min' => 'La descripción debe tener al menos 10 caracteres.',
            'pet_gender.required' => 'El sexo de la mascota es requerido.',
            'pet_species.required' => 'La especie de la mascota es requerida.',
            'manual_location.min' => 'La ubicación manual debe tener al menos 15 caracteres.',
            'holder_name.required_if' => 'Dejanos tu nombre para que su familia sepa a quién buscar.',
            'holder_phone.required_if' => 'Dejanos un teléfono para que su familia te pueda llamar.',
            'holder_phone.regex' => 'Escribí sólo el número, con código de área.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $hasGPS = $this->filled('gps_latitude') && $this->filled('gps_longitude');
            $hasManualLocation = $this->filled('manual_location') && strlen(trim($this->manual_location)) >= 15;

            if (! $hasGPS && ! $hasManualLocation) {
                $validator->errors()->add(
                    'location',
                    'Debe proporcionar coordenadas GPS o ingresar una ubicación manual detallada.'
                );
            }
        });
    }
}
