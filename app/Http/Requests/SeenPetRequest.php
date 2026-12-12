<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SeenPetRequest extends FormRequest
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
        return array_merge([
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'pet_gender' => 'required|in:F,M,U',
            'pet_remarks' => 'required|string',
            'photo-front' => 'required|file|image|mimes:jpeg,jpg,png,webp|max:10240',
            'gps_latitude' => 'nullable|numeric|between:-90,90',
            'gps_longitude' => 'nullable|numeric|between:-180,180',
            'sighting_datetime' => 'required|date|before_or_equal:now',
        ]);
    }

    public function messages()
    {
        return [
            'photo-front.required' => 'La foto del animal es necesaria.',
            'sighting_datetime.required' => 'La fecha y hora del avistamiento es necesaria.',
            'sighting_datetime.date' => 'La fecha y hora del avistamiento debe ser una fecha válida.',
            'sighting_datetime.before_or_equal' => 'La fecha y hora del avistamiento no puede ser en el futuro.',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @return void
     */
    public function withValidator(Validator $validator)
    {
        // ...
    }
}
