<?php

namespace App\Http\Requests\Exchange;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters of GET /meidam/v1/cases, as MEIDAM-AR Intercambio 0.3.0 defines them.
 * The partner middleware already decided who may call it.
 */
class ListExchangeCasesRequest extends FormRequest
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
            'type' => ['nullable', 'in:lost,found,seen'],
            'species' => ['nullable', 'in:D,C'],
            'state' => ['nullable', 'string', 'max:60'],
            'lat' => ['nullable', 'required_with:lng,radius_km', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat,radius_km', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'required_with:lat,lng', 'numeric', 'gt:0', 'max:50'],
            'ids' => ['nullable', 'string', 'max:3000'],
            'limit' => ['nullable', 'integer', 'between:1,100'],
            'cursor' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'type admite lost, found o seen.',
            'species.in' => 'species admite D o C.',
            'lat.required_with' => 'lat, lng y radius_km van juntos.',
            'lng.required_with' => 'lat, lng y radius_km van juntos.',
            'radius_km.required_with' => 'lat, lng y radius_km van juntos.',
            'radius_km.max' => 'El radio admite hasta 50 km.',
            'limit.between' => 'limit admite de 1 a 100.',
        ];
    }

    /**
     * @return array{type?: string, species?: string, state?: string, lat?: float, lng?: float, radius_km?: float, ids?: list<string>}
     */
    public function filters(): array
    {
        if ($this->filled('ids')) {
            return ['ids' => array_slice(array_values(array_filter(array_map('trim', explode(',', (string) $this->string('ids'))))), 0, 50)];
        }

        return array_filter([
            'type' => $this->input('type'),
            'species' => $this->input('species'),
            'state' => $this->input('state'),
            'lat' => $this->filled('radius_km') ? $this->float('lat') : null,
            'lng' => $this->filled('radius_km') ? $this->float('lng') : null,
            'radius_km' => $this->filled('radius_km') ? $this->float('radius_km') : null,
        ], fn (mixed $value): bool => $value !== null);
    }
}
