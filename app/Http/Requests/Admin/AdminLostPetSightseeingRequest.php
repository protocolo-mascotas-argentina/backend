<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdminLostPetSightseeingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage posts') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gps_latitude' => 'required|numeric|between:-90,90',
            'gps_longitude' => 'required|numeric|between:-180,180',
            'manual_location' => 'nullable|string|max:500',
            'seen_at' => 'required|date|before_or_equal:now',
            'description' => 'nullable|string|max:1000',
            'photo' => 'nullable|file|image|mimes:jpeg,jpg,png,webp|max:10240',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gps_latitude.required' => 'Seleccioná un punto en el mapa.',
            'gps_longitude.required' => 'Seleccioná un punto en el mapa.',
            'seen_at.required' => 'Indicá cuándo fue el avistamiento.',
            'seen_at.before_or_equal' => 'La fecha del avistamiento no puede ser futura.',
            'photo.image' => 'El archivo debe ser una imagen.',
            'photo.max' => 'La foto no puede superar los 10MB.',
        ];
    }
}
