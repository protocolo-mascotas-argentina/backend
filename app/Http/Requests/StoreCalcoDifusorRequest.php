<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalcoDifusorRequest extends FormRequest
{
    /**
     * Any verified account may help; the route already requires both.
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
            'zone' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', Rule::in(array_keys(config('biz.geo.states')))],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s()-]{6,30}$/'],
            'needs_calcos' => ['boolean'],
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
            'province.required' => 'Elegí tu provincia.',
            'province.in' => 'Elegí una provincia de la lista.',
            'phone.regex' => 'Revisá el teléfono: solo números, espacios y +.',
        ];
    }

    /**
     * @return array{zone: string, city: string, province: string, phone: ?string, needs_calcos: bool}
     */
    public function details(): array
    {
        return [
            'zone' => trim($this->validated('zone')),
            'city' => trim($this->validated('city')),
            'province' => $this->validated('province'),
            'phone' => filled($this->validated('phone')) ? trim($this->validated('phone')) : null,
            'needs_calcos' => $this->boolean('needs_calcos'),
        ];
    }
}
